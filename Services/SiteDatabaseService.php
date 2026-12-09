<?php

namespace App\Apps\CmsproVhost\Services;

use App\Apps\CmsproVhost\Models\SiteDatabase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

/**
 * 站点数据库凭据：建站即建库，并把库名 / 账号 / 密码留在本地。
 *
 * 面板 `database/add` 负责真正的建库与授权，`database/find` 只回库名与账号、
 * 不回密码，所以密码由本应用生成并存 `app_cmspro_vhost_site_databases`，
 * 管理页据此展示，供站点部署 CMS 时填写。
 */
class SiteDatabaseService
{
    public const TABLE = 'app_cmspro_vhost_site_databases';

    private const NAME_PREFIX = 'vhost_';

    /** 库名生成尝试次数（避免与面板既有库重名） */
    private const NAME_ATTEMPTS = 3;

    public static function tableExists(): bool
    {
        return Schema::hasTable(self::TABLE);
    }

    public static function get(int $siteId): ?SiteDatabase
    {
        if ($siteId <= 0 || ! self::tableExists()) {
            return null;
        }

        return SiteDatabase::query()->where('site_id', $siteId)->first();
    }

    /**
     * 确保站点拥有数据库；已存在则直接返回本地记录。
     *
     * 面板 api_version >= 3 时以面板为唯一数据源：
     *  - 先 GET /host/v1/site/database 取站点关联库（老站点/面板侧先建过的情况）；
     *  - 没有就 addDatabase（带 siteid 建立关联），密码优先用面板回读值；
     *  - 面板未回读密码（旧面板）时才用本应用生成的 16 位密码。
     *
     * 返回 warning 而非抛异常：建站流程中建库失败不应回滚站点本身。
     *
     * @return array{record: ?SiteDatabase, warning: string}
     */
    public static function ensure(int $siteId, string $domain, VhostApiClient $client): array
    {
        if ($siteId <= 0) {
            return ['record' => null, 'warning' => '站点 ID 无效，已跳过建库'];
        }

        $existing = self::get($siteId);
        if ($existing !== null) {
            return ['record' => $existing, 'warning' => ''];
        }

        if (! self::tableExists()) {
            return ['record' => null, 'warning' => '数据库凭据表不存在，请升级应用后再建库'];
        }

        // 面板已有该站点的库：直接以面板为准落本地（老站点补建、或面板侧手动建过）
        try {
            $panelDb = $client->siteDatabase($siteId);
        } catch (Throwable) {
            $panelDb = null; // 旧面板没有 site/database，按新流程建
        }
        if (is_array($panelDb) && trim((string) ($panelDb['name'] ?? '')) !== '') {
            return self::storeFromPanel($siteId, $domain, $panelDb, '');
        }

        $lastError = '未知错误';
        for ($i = 0; $i < self::NAME_ATTEMPTS; $i++) {
            $dbName = self::pickName($client);
            $password = Str::random(16);
            try {
                // sid 传站点 ID：面板据此建立「站点 → 数据库」关联，site/database 才查得到
                $client->addDatabase($dbName, $dbName, $password, $siteId, 0, '站点 ' . $domain);
                $found = $client->findDatabase($dbName);
            } catch (Throwable $e) {
                $lastError = $e->getMessage();
                continue;
            }

            // 面板对同名库返回既有记录（api_version 3 起不再报错）：属于别的站点就换名重试，
            // 否则两个站点会共用一个库
            $foundSite = (int) ($found['siteid'] ?? 0);
            if ($foundSite > 0 && $foundSite !== $siteId) {
                $lastError = '库名 ' . $dbName . ' 已被站点 ' . $foundSite . ' 占用，已换名重试';
                continue;
            }

            return self::storeFromPanel($siteId, $domain, is_array($found) ? $found : [], $password, $dbName);
        }

        return ['record' => null, 'warning' => '数据库创建失败：' . $lastError];
    }

    /**
     * 把面板返回的库记录落到本地表（本地表降级为展示/历史兼容）。
     *
     * @param array<string,mixed> $found 面板返回记录
     * @param string $fallbackPassword 面板未回读密码时使用的本地密码
     * @param string|null $fallbackName 面板未回读库名时使用的本地库名
     * @return array{record: ?SiteDatabase, warning: string}
     */
    private static function storeFromPanel(int $siteId, string $domain, array $found, string $fallbackPassword, ?string $fallbackName = null): array
    {
        $name = trim((string) ($found['name'] ?? $fallbackName ?? ''));
        if ($name === '') {
            return ['record' => null, 'warning' => '面板未返回数据库名，凭据未保存'];
        }
        $user = trim((string) ($found['username'] ?? $name));
        $password = (string) ($found['password'] ?? '');
        if ($password === '') {
            $password = $fallbackPassword;
        }
        $recordId = (int) ($found['id'] ?? $found['record_id'] ?? 0);

        try {
            $record = SiteDatabase::query()->create([
                'site_id' => $siteId,
                'domain' => $domain,
                'db_name' => $name,
                'db_user' => $user,
                'db_password' => $password,
                'db_record_id' => $recordId,
            ]);
        } catch (Throwable $e) {
            return ['record' => null, 'warning' => '数据库已创建但凭据保存失败：' . $e->getMessage()];
        }

        return ['record' => $record, 'warning' => ''];
    }

    /**
     * 重设密码后同步本地凭据表（面板是唯一真实来源，本地只做展示缓存）。
     */
    public static function replacePassword(int $siteId, string $newPassword, int $recordId = 0): ?SiteDatabase
    {
        if ($siteId <= 0 || $newPassword === '' || ! self::tableExists()) {
            return null;
        }

        $record = self::get($siteId);
        if ($record === null) {
            return null;
        }

        $record->db_password = $newPassword;
        if ($recordId > 0) {
            $record->db_record_id = $recordId;
        }
        $record->save();

        return $record;
    }

    /** 站点删除时清理本地凭据（面板库记录与库本身不在此处理）。 */
    public static function forget(int $siteId): void
    {
        if ($siteId <= 0 || ! self::tableExists()) {
            return;
        }

        SiteDatabase::query()->where('site_id', $siteId)->delete();
    }

    /**
     * 供页面展示的数组（密码单独给出，模型自身对 JSON 隐藏密码）。
     *
     * @return array{db_name: string, db_user: string, db_password: string, db_record_id: int, created_at: string}|null
     */
    public static function present(?SiteDatabase $record): ?array
    {
        if ($record === null) {
            return null;
        }

        return [
            'db_name' => (string) $record->db_name,
            'db_user' => (string) $record->db_user,
            'db_password' => (string) $record->db_password,
            'db_record_id' => (int) $record->db_record_id,
            'created_at' => (string) $record->created_at,
        ];
    }

    /** 生成不与面板既有库重名的库名。 */
    private static function pickName(VhostApiClient $client): string
    {
        $name = '';

        for ($i = 0; $i < self::NAME_ATTEMPTS; $i++) {
            $name = self::NAME_PREFIX . strtolower(Str::random(6));
            if ($client->findDatabase($name) === null) {
                return $name;
            }
        }

        return $name;
    }
}
