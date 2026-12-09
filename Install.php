<?php

namespace App\Apps\CmsproVhost;

use App\Models\ConfigGroup;
use App\Models\ConfigItem;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * 虚拟主机应用 · 安装 / 卸载 / 升级脚本。
 *
 * 安装脚本负责：执行 Migrations（站点数据库凭据表）、以 manifest.json 为唯一基准
 * 三向同步配置组与配置项（新增 / 保留用户 value / 删除残留），卸载时删表并清理配置。
 */
class Install
{
    private const APP_ID = 'cmspro.vhost';

    private const APP_ID_NORMALIZED = 'cmspro_vhost';

    private const LOG_TAG = '[cmspro.vhost][install] ';

    /**
     * 升级时需要清理的废弃文件（相对应用根目录）。
     * 解压覆盖只覆盖不删除，历史删除的文件须在此登记；禁止列入运行时数据。
     */
    private const OBSOLETE_FILES = [];

    public function install(): void
    {
        $this->runMigrations();
        $this->seedDefaultConfigs();
        $this->syncMenuOrder();
        $this->clearAppCache();
        Log::info(self::LOG_TAG . '安装完成');
    }

    public function uninstall(): void
    {
        $this->rollbackMigrations();
        $this->removeConfigs();
        $this->clearAppCache();
        Log::info(self::LOG_TAG . '卸载完成');
    }

    public function upgrade(string $fromVersion, string $toVersion): void
    {
        $this->runMigrations();
        $this->seedDefaultConfigs();
        $this->syncMenuOrder();
        $this->cleanObsoleteFiles();
        $this->clearAppCache();
        Log::info(self::LOG_TAG . "升级完成：{$fromVersion} → {$toVersion}");
    }

    /**
     * 按 manifest 的 children.order 重排本应用菜单。
     *
     * 框架的菜单同步只在「新建菜单」时写入 sort，升级不覆盖既有 sort，
     * 新增菜单会与旧菜单同 sort（只能靠 id 兜底排序）。这里按 manifest 显式校正，
     * 保证「数据库管理」稳定排在「应用设置」之前。
     */
    protected function syncMenuOrder(): void
    {
        $path = base_path('app/Apps/CmsproVhost/manifest.json');
        if (! is_file($path)) {
            return;
        }
        $manifest = json_decode((string) file_get_contents($path), true);
        if (! is_array($manifest)) {
            return;
        }

        foreach (($manifest['menus'] ?? []) as $group) {
            foreach (($group['children'] ?? []) as $child) {
                $code = trim((string) ($child['code'] ?? ''));
                if ($code === '' || ! isset($child['order'])) {
                    continue;
                }

                \App\Models\AdminMenu::where('app_id', self::APP_ID)
                    ->where('code', $code)
                    ->where('terminal_type', 'admin')
                    ->update(['sort' => (int) $child['order']]);
            }
        }
    }

    /** 执行 Migrations 目录中的迁移（已记录在 migrations 表的跳过）。 */
    protected function runMigrations(): void
    {
        $dir = __DIR__ . '/Migrations';
        if (! is_dir($dir)) {
            return;
        }

        foreach (glob($dir . '/*.php') ?: [] as $file) {
            $name = pathinfo($file, PATHINFO_FILENAME);
            if (DB::table('migrations')->where('migration', $name)->exists()) {
                continue;
            }

            $migration = require $file;
            if (! is_object($migration) || ! method_exists($migration, 'up')) {
                continue;
            }

            $migration->up();
            DB::table('migrations')->insert([
                'migration' => $name,
                'batch' => (int) DB::table('migrations')->max('batch') + 1,
            ]);
        }
    }

    /** 回滚本应用的迁移（卸载时删表，与迁移里的 down() 保持一致）。 */
    protected function rollbackMigrations(): void
    {
        $dir = __DIR__ . '/Migrations';
        if (! is_dir($dir)) {
            return;
        }

        $files = glob($dir . '/*.php') ?: [];
        usort($files, static fn (string $a, string $b): int => strcmp($b, $a));

        foreach ($files as $file) {
            $name = pathinfo($file, PATHINFO_FILENAME);
            if (! DB::table('migrations')->where('migration', $name)->exists()) {
                continue;
            }

            $migration = require $file;
            if (is_object($migration) && method_exists($migration, 'down')) {
                $migration->down();
            }
            DB::table('migrations')->where('migration', $name)->delete();
        }
    }

    /**
     * 以 manifest 为基准同步配置。
     * 已存在的配置项只同步结构（name/type/tips/sort/status），绝不覆盖用户保存的 value。
     */
    protected function seedDefaultConfigs(): void
    {
        $path = base_path('app/Apps/CmsproVhost/manifest.json');
        if (! is_file($path)) {
            return;
        }
        $manifest = json_decode((string) file_get_contents($path), true);
        if (! is_array($manifest)) {
            return;
        }

        $manifestCodes = [];

        foreach (($manifest['config_groups'] ?? []) as $groupIndex => $groupDef) {
            $groupCode = 'app_' . self::APP_ID_NORMALIZED . '_' . ($groupDef['name'] ?? '');
            $group = ConfigGroup::updateOrCreate(
                ['code' => $groupCode],
                [
                    'name' => (string) ($groupDef['title'] ?? $groupDef['name'] ?? ''),
                    'app_id' => self::APP_ID,
                    'sort' => (int) $groupIndex,
                    'status' => 1,
                ]
            );

            foreach (($groupDef['items'] ?? []) as $index => $item) {
                if (! isset($item['name'])) {
                    continue;
                }
                $code = 'app_' . self::APP_ID_NORMALIZED . '_' . $item['name'];
                $manifestCodes[] = $code;

                $structure = [
                    'code' => $code,
                    'group_id' => $group->id,
                    'name' => (string) ($item['title'] ?? $item['name']),
                    'type' => (string) ($item['type'] ?? 'text'),
                    'tips' => (string) ($item['tips'] ?? ''),
                    'sort' => (int) ($item['sort'] ?? $index),
                    'status' => 1,
                ];

                $existing = ConfigItem::where('code', $code)->first();
                if ($existing !== null) {
                    // 已存在：只同步结构，保留用户 value
                    $structureWithoutValue = $structure;
                    $existing->update($structureWithoutValue);
                    continue;
                }

                ConfigItem::create($structure + ['value' => (string) ($item['value'] ?? '')]);
            }
        }

        // 清理 manifest 已删除的配置项，避免设置页出现幽灵字段
        ConfigItem::where('code', 'like', 'app_' . self::APP_ID_NORMALIZED . '_%')
            ->whereNotIn('code', $manifestCodes)
            ->delete();
        ConfigGroup::where('app_id', self::APP_ID)->whereDoesntHave('items')->delete();
    }

    /** 卸载时全量清理本应用配置（先删项再删组，兜底按 code 前缀清理） */
    protected function removeConfigs(): void
    {
        try {
            $groupIds = ConfigGroup::where('app_id', self::APP_ID)->pluck('id')->all();
            if ($groupIds !== []) {
                ConfigItem::whereIn('group_id', $groupIds)->delete();
            }
            ConfigItem::where('code', 'like', 'app_' . self::APP_ID_NORMALIZED . '_%')->delete();
            ConfigGroup::where('app_id', self::APP_ID)->delete();
        } catch (Throwable $e) {
            Log::warning(self::LOG_TAG . '清理配置失败', ['error' => $e->getMessage()]);
        }
    }

    /** 清理升级中已废弃的文件（只删登记的清单，不碰运行时数据） */
    protected function cleanObsoleteFiles(): void
    {
        foreach (self::OBSOLETE_FILES as $relative) {
            $path = base_path('app/Apps/CmsproVhost/' . ltrim($relative, '/'));
            if (is_file($path)) {
                @unlink($path);
            }
        }
    }

    protected function clearAppCache(): void
    {
        Cache::forget('cmspro.vhost:config');
    }
}
