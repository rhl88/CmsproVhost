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

        try {
            $dbName = self::pickName($client);
            $password = Str::random(16);
            $client->addDatabase($dbName, $dbName, $password, 0, 0, '站点 ' . $domain);
            // 面板不回密码，库名 / 账号 / 记录 ID 从 find 回读
            $found = $client->findDatabase($dbName);
        } catch (Throwable $e) {
            return ['record' => null, 'warning' => '数据库创建失败：' . $e->getMessage()];
        }

        try {
            $record = SiteDatabase::query()->create([
                'site_id' => $siteId,
                'domain' => $domain,
                'db_name' => (string) ($found['name'] ?? $dbName),
                'db_user' => (string) ($found['username'] ?? $dbName),
                'db_password' => $password,
                'db_record_id' => (int) ($found['id'] ?? 0),
            ]);
        } catch (Throwable $e) {
            return ['record' => null, 'warning' => '数据库已创建但凭据保存失败：' . $e->getMessage()];
        }

        return ['record' => $record, 'warning' => ''];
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
