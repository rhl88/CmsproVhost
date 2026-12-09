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
            ->assertSee('Redis');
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
}
