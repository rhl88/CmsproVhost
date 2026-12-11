<?php

namespace App\Apps\CmsproVhost\Tests\Feature;

use App\Apps\CmsproVhost\Tests\VhostTestCase;
use App\Models\ConfigItem;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;

/**
 * 数据库管理页：MySQL 列表与密码重设、备份、删除，Redis 状态与启停。
 */
class VhostDatabaseAdminTest extends VhostTestCase
{
    private const BASE = '/admin/cmspro/vhost';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAppConfigs();
        ConfigItem::where('code', 'app_cmspro_vhost_api_key')
            ->update(['value' => Crypt::encryptString('test-api-key')]);
    }

    private function dbRow(): array
    {
        return [
            'id' => 3,
            'record_id' => 3,
            'name' => 'vhost_abc123',
            'username' => 'vhost_abc123',
            'password' => 'Xk9mQ2pL7vR4sT8n',
            'host' => '127.0.0.1',
            'port' => 3306,
            'charset' => 'utf8mb4',
            'siteid' => 9,
            'addtime' => '2026-12-09 10:20:30',
        ];
    }

    private function fakePanel(): void
    {
        Http::fake(function (Request $request) {
            $url = $request->url();

            if (str_contains($url, '/host/v1/database/list')) {
                return Http::response(['ok' => true, 'data' => [
                    'items' => [$this->dbRow()], 'total' => 1,
                ]]);
            }
            if (str_contains($url, '/host/v1/site/list')) {
                return Http::response(['ok' => true, 'data' => [
                    ['id' => 9, 'name' => 'demo.example.com', 'path' => '/www/demo.example.com', 'status' => 1],
                ]]);
            }
            if (str_contains($url, '/host/v1/database/password')) {
                $row = $this->dbRow();
                $row['password'] = 'NewPass2468Abcd';

                return Http::response([
                    'ok' => true,
                    'data' => $row,
                    'password_changed' => true,
                    'env_synced' => false,
                    'warning' => '站点 .env 未找到',
                ]);
            }
            if (str_contains($url, '/host/v1/service/status')) {
                return Http::response(['ok' => true, 'data' => true]);
            }

            return Http::response(['ok' => true]);
        });
    }

    public function test_page_renders_mysql_and_redis_tabs(): void
    {
        $this->actingAdmin();
        $this->fakePanel();

        $this->get(self::BASE . '/databases')
            ->assertOk()
            ->assertSee('MySQL')
            ->assertSee('Redis')
            ->assertSee('服务信息')
            ->assertSee('redisDbTabs')
            ->assertSee('加 * 号可模糊搜索');
    }

    public function test_list_merges_site_name(): void
    {
        $this->actingAdmin();
        $this->fakePanel();

        $this->getJson(self::BASE . '/api/databases')
            ->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.items.0.name', 'vhost_abc123')
            ->assertJsonPath('data.items.0.site_name', 'demo.example.com');
    }

    public function test_reset_password_returns_new_password(): void
    {
        $this->actingAdmin();
        $this->fakePanel();

        $res = $this->postJson(self::BASE . '/api/databases/3/password', [])
            ->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.database.password', 'NewPass2468Abcd');

        $this->assertSame('站点 .env 未找到', $res->json('data.warning'));

        // 未传密码时按「自动生成」提交，交给面板生成
        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/host/v1/database/password')
            && $request['generate'] === true
            && $request['id'] === 3);
    }

    public function test_reset_password_rejects_too_short_manual_password(): void
    {
        $this->actingAdmin();
        $this->fakePanel();

        $this->postJson(self::BASE . '/api/databases/3/password', ['password' => '123'])
            ->assertStatus(422);
    }

    public function test_backup_and_delete_call_panel(): void
    {
        $this->actingAdmin();
        $this->fakePanel();

        $this->postJson(self::BASE . '/api/databases/3/backup', [])
            ->assertOk()
            ->assertJsonPath('code', 0);

        $this->postJson(self::BASE . '/api/databases/3/delete', [])
            ->assertOk()
            ->assertJsonPath('code', 0);

        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/host/v1/database/backup'));
        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/host/v1/database/delete'));
    }

    public function test_create_database_generates_name_and_password(): void
    {
        $this->actingAdmin();
        Http::fake(function (Request $request) {
            if (str_contains($request->url(), '/host/v1/database/add')) {
                return Http::response(['ok' => true, 'data' => [
                    'id' => 7, 'name' => $request['name'], 'username' => $request['user'],
                    'password' => $request['password'], 'host' => '127.0.0.1', 'port' => 3306,
                    'charset' => 'utf8mb4', 'siteid' => (int) $request['siteid'],
                ]]);
            }

            return Http::response(['ok' => true, 'data' => null]);
        });

        $res = $this->postJson(self::BASE . '/api/databases', ['ps' => '财务系统'])
            ->assertOk()
            ->assertJsonPath('code', 0);

        $db = $res->json('data.database');
        $this->assertMatchesRegularExpression('/^vhost_[a-z0-9]{6}$/', $db['name']);
        $this->assertSame($db['name'], $db['username']);
        $this->assertSame(16, strlen($db['password']));

        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/host/v1/database/add')
            && $request['ps'] === '财务系统'
            && $request['siteid'] === 0);
    }

    public function test_root_account_reports_unavailable_when_panel_lacks_endpoint(): void
    {
        $this->actingAdmin();
        Http::fake(fn () => Http::response(['ok' => false, 'message' => '未知接口：/host/v1/database/root']));

        $this->getJson(self::BASE . '/api/database-root')
            ->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.available', false);
    }

    public function test_root_account_and_password_reset_when_panel_supports_it(): void
    {
        $this->actingAdmin();
        Http::fake(function (Request $request) {
            if (str_contains($request->url(), '/host/v1/database/root')) {
                if ($request->method() === 'POST') {
                    return Http::response([
                        'ok' => true,
                        'data' => ['user' => 'root', 'host' => '127.0.0.1', 'port' => 3306, 'password' => $request['password']],
                        'password_changed' => true,
                        'env_synced' => (bool) $request['sync_env'],
                    ]);
                }

                return Http::response(['ok' => true, 'data' => [
                    'user' => 'root', 'host' => 'localhost', 'port' => 3306, 'password' => 'RootPass12345678',
                ]]);
            }

            return Http::response(['ok' => true, 'data' => null]);
        });

        $this->getJson(self::BASE . '/api/database-root')
            ->assertOk()
            ->assertJsonPath('data.available', true)
            ->assertJsonPath('data.account.user', 'root')
            ->assertJsonPath('data.account.password', 'RootPass12345678');

        $this->postJson(self::BASE . '/api/database-root/password', ['mode' => 'manual', 'password' => 'NewRoot2468', 'sync_env' => 1])
            ->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.password', 'NewRoot2468')
            ->assertJsonPath('data.env_synced', true);
    }

    public function test_redis_info_degrades_when_panel_lacks_endpoint(): void
    {
        $this->actingAdmin();
        Http::fake(fn () => Http::response(['ok' => false, 'message' => '未知接口：/host/v1/redis/info']));

        $this->getJson(self::BASE . '/api/redis/info')
            ->assertOk()
            ->assertJsonPath('data.available', false);
    }

    public function test_redis_info_returns_when_panel_supports_it(): void
    {
        $this->actingAdmin();
        Http::fake(fn () => Http::response(['ok' => true, 'data' => [
            'version' => '7.2.4', 'port' => 6379, 'uptime_human' => '3 天 4 小时',
            'clients' => 12, 'memory' => '18.6M', 'maxmemory_human' => '512M',
            'keys' => 2048, 'hit_rate' => '97.3%', 'ops' => 512, 'persistence' => 'RDB 正常',
            'databases' => [['db' => 0, 'keys' => 2048, 'expires' => 120]],
        ]]));

        $this->getJson(self::BASE . '/api/redis/info')
            ->assertOk()
            ->assertJsonPath('data.available', true)
            ->assertJsonPath('data.info.version', '7.2.4')
            ->assertJsonPath('data.info.databases.0.keys', 2048);
    }

    public function test_redis_status_and_unsupported_action(): void
    {
        $this->actingAdmin();
        $this->fakePanel();

        $this->getJson(self::BASE . '/api/redis')
            ->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.running', true);

        $this->postJson(self::BASE . '/api/redis/restart', [])
            ->assertOk()
            ->assertJsonPath('code', 0);

        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/host/v1/service/admin'));

        // 路由 only 允许 start/stop/restart，其它动作进不来
        $this->postJson(self::BASE . '/api/redis/reload', [])->assertNotFound();
    }

    public function test_redis_keys_list_normalizes_fields_and_validates_db(): void
    {
        $this->actingAdmin();
        Http::fake(fn (Request $request) => Http::response([
            'ok' => true,
            'data' => [
                'total' => 2,
                'items' => [
                    ['name' => 'cache:a', 'val' => 'hello', 'value_type' => 'string', 'value_length' => 5, 'expire' => 3600],
                    ['key' => 'cache:b', 'value' => 'world', 'type' => 'string', 'length' => 5, 'ttl' => -1],
                ],
            ],
        ]));

        $this->getJson(self::BASE . '/api/redis/keys?db=1&keyword=*cache*&page=1&per_page=20')
            ->assertOk()
            ->assertJsonPath('data.total', 2)
            ->assertJsonPath('data.items.0.key', 'cache:a')
            ->assertJsonPath('data.items.0.value', 'hello')
            ->assertJsonPath('data.items.0.type', 'string')
            ->assertJsonPath('data.items.0.ttl', 3600)
            ->assertJsonPath('data.items.1.ttl', -1);

        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/host/v1/redis/keys')
            && str_contains($request->url(), 'db=1')
            && str_contains($request->url(), 'keyword=%2Acache%2A'));

        $this->getJson(self::BASE . '/api/redis/keys?db=99')
            ->assertOk()
            ->assertJsonPath('code', 40001);
    }

    public function test_redis_key_delete_and_update(): void
    {
        $this->actingAdmin();
        Http::fake(fn () => Http::response(['ok' => true, 'data' => []]));

        $this->postJson(self::BASE . '/api/redis/key/delete', ['db' => 0, 'key' => 'cache:a'])
            ->assertOk()
            ->assertJsonPath('code', 0);

        $this->postJson(self::BASE . '/api/redis/key/update', ['db' => 0, 'key' => 'cache:a', 'value' => 'new'])
            ->assertOk()
            ->assertJsonPath('code', 0);

        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/host/v1/redis/key/delete')
            && $request->data()['key'] === 'cache:a');
        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/host/v1/redis/key/update')
            && $request->data()['value'] === 'new');

        // 缺键名 / 非法 db
        $this->postJson(self::BASE . '/api/redis/key/delete', ['db' => 0, 'key' => ''])
            ->assertOk()
            ->assertJsonPath('code', 40001);
        $this->postJson(self::BASE . '/api/redis/key/update', ['db' => 16, 'key' => 'x', 'value' => 'y'])
            ->assertOk()
            ->assertJsonPath('code', 40001);
    }

    public function test_redis_keys_degrade_when_panel_lacks_endpoint(): void
    {
        $this->actingAdmin();
        Http::fake(fn () => Http::response(['ok' => false, 'message' => '未知接口：/host/v1/redis/keys']));

        $this->getJson(self::BASE . '/api/redis/keys')
            ->assertOk()
            ->assertJsonPath('code', 50001);
    }

    // ══ 备份中心 ══════════════════════════════════════════════════════

    public function test_page_contains_backup_center_markup(): void
    {
        $this->actingAdmin();
        $this->fakePanel();

        $this->get(self::BASE . '/databases')
            ->assertOk()
            ->assertSee('bakList')
            ->assertSee('bakAuto')
            ->assertSee('openBackups')
            ->assertSee('导入 SQL');
    }

    public function test_backups_list_and_download(): void
    {
        $this->actingAdmin();
        Http::fake(function (Request $request) {
            $url = $request->url();
            if (str_contains($url, '/host/v1/database/backups')) {
                return Http::response(['ok' => true, 'data' => [
                    'items' => [[
                        'id' => 12, 'type' => 1, 'pid' => 3, 'name' => 'db_vhost_abc123_20261211_101500.sql',
                        'size' => 2048, 'addtime' => '2026-12-11 10:15:00', 'exists' => true,
                    ]],
                    'dir' => 'D:/cmspro/data/backups',
                ]]);
            }
            if (str_contains($url, '/host/v1/database/backup/download')) {
                return Http::response('-- SQL DUMP --', 200, [
                    'Content-Type' => 'application/octet-stream',
                    'Content-Disposition' => 'attachment; filename="db_vhost_abc123_20261211_101500.sql"',
                ]);
            }

            return Http::response(['ok' => true, 'data' => null]);
        });

        $this->getJson(self::BASE . '/api/databases/3/backups')
            ->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.items.0.name', 'db_vhost_abc123_20261211_101500.sql');

        $res = $this->get(self::BASE . '/api/database-backups/12/download')->assertOk();
        $this->assertSame('-- SQL DUMP --', $res->getContent());
        $this->assertStringContainsString('db_vhost_abc123_20261211_101500.sql', (string) $res->headers->get('content-disposition'));

        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/host/v1/database/backups?id=3'));
    }

    public function test_restore_takes_auto_backup_then_restores(): void
    {
        $this->actingAdmin();
        Http::fake(function (Request $request) {
            $url = $request->url();
            if (str_contains($url, '/host/v1/database/backup/restore')) {
                return Http::response(['ok' => true, 'data' => ['db' => 'vhost_abc123', 'backup' => 'db_x.sql']]);
            }
            if (str_contains($url, '/host/v1/database/backup')) {
                return Http::response(['ok' => true, 'data' => ['id' => 99, 'name' => 'db_auto.sql', 'size' => 10]]);
            }

            return Http::response(['ok' => true, 'data' => null]);
        });

        $this->postJson(self::BASE . '/api/database-backups/12/restore', [
            'databaseid' => 3,
            'auto_backup' => 1,
        ])->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.auto_backup.name', 'db_auto.sql')
            ->assertJsonPath('data.restore.db', 'vhost_abc123');

        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/host/v1/database/backup/restore')
            && $request['id'] === 12);
    }

    public function test_delete_backup_calls_panel(): void
    {
        $this->actingAdmin();
        Http::fake(fn () => Http::response(['ok' => true, 'data' => true]));

        $this->postJson(self::BASE . '/api/database-backups/12/delete', [])
            ->assertOk()
            ->assertJsonPath('code', 0);

        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/host/v1/database/backup/delete')
            && $request['id'] === 12);
    }

    public function test_import_sql_uploads_file_to_panel(): void
    {
        $this->actingAdmin();
        Http::fake(function (Request $request) {
            $url = $request->url();
            if (str_contains($url, '/host/v1/database/backup')) {
                return Http::response(['ok' => true, 'data' => ['id' => 77, 'name' => 'db_before_import.sql']]);
            }
            if (str_contains($url, '/host/v1/database/import')) {
                return Http::response(['ok' => true, 'data' => ['db' => 'vhost_abc123', 'file' => 'dump.sql']]);
            }

            return Http::response(['ok' => true, 'data' => null]);
        });

        $this->post(self::BASE . '/api/databases/3/import', [
            'sql' => \Illuminate\Http\UploadedFile::fake()->createWithContent('dump.sql', "CREATE TABLE t (id INT);\n"),
            'auto_backup' => 1,
        ])->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.import.db', 'vhost_abc123');

        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/host/v1/database/import?id=3')
            && $request->method() === 'POST');
    }

    public function test_import_rejects_non_sql_file(): void
    {
        $this->actingAdmin();
        $this->fakePanel();

        $this->post(self::BASE . '/api/databases/3/import', [
            'sql' => \Illuminate\Http\UploadedFile::fake()->createWithContent('dump.zip', 'PK'),
        ])->assertOk()
            ->assertJsonPath('code', 40001);
    }
}
