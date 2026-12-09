<?php

namespace App\Apps\CmsproVhost\Tests\Feature;

use App\Apps\CmsproVhost\Models\SiteDatabase;
use App\Apps\CmsproVhost\Tests\VhostTestCase;
use App\Models\ConfigItem;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;

/**
 * 重设密码：面板 api_version >= 3 走 site/database（面板生成并回传新密码），
 * 旧面板回落 database/password（本应用生成密码）。
 */
class VhostSiteDatabaseResetTest extends VhostTestCase
{
    private const BASE = '/admin/cmspro/vhost';

    protected function setUp(): void
    {
        parent::setUp();

        $migration = require __DIR__ . '/../../Migrations/2026_12_08_000001_create_app_cmspro_vhost_site_databases_table.php';
        $migration->up();

        $this->seedAppConfigs();
        ConfigItem::where('code', 'app_cmspro_vhost_api_key')
            ->update(['value' => Crypt::encryptString('test-api-key')]);

        SiteDatabase::query()->create([
            'site_id' => 9,
            'domain' => 'demo.example.com',
            'db_name' => 'vhost_abc123',
            'db_user' => 'vhost_abc123',
            'db_password' => 'old-pass-0001',
            'db_record_id' => 3,
        ]);
    }

    public function test_reset_uses_panel_and_returns_new_password(): void
    {
        $this->actingAdmin();
        Http::fake(function (Request $request) {
            if (str_contains($request->url(), '/host/v1/site/database') && $request->method() === 'POST') {
                return Http::response([
                    'ok' => true,
                    'data' => [
                        'id' => 7, 'name' => 'vhost_abc123', 'username' => 'vhost_abc123',
                        'password' => 'N3w-Passw0rd!x', 'siteid' => 9,
                    ],
                    'password_changed' => true,
                    'env_synced' => true,
                    'warning' => '',
                ]);
            }

            return Http::response(['ok' => true]);
        });

        $res = $this->postJson(self::BASE . '/api/sites/9/database/reset')
            ->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.password', 'N3w-Passw0rd!x')
            ->assertJsonPath('data.database.db_password', 'N3w-Passw0rd!x');

        $this->assertSame('', (string) $res->json('data.warning'));

        // 本地凭据表同步为新密码与面板记录 ID
        $row = SiteDatabase::query()->where('site_id', 9)->first();
        $this->assertSame('N3w-Passw0rd!x', (string) $row->db_password);
        $this->assertSame(7, (int) $row->db_record_id);

        // 请求带站点 ID，让面板按站点定位数据库
        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/host/v1/site/database')
            && $request->method() === 'POST'
            && (int) $request['siteid'] === 9
            && ($request['generate'] ?? false) === true);
    }

    public function test_reset_falls_back_for_legacy_panel(): void
    {
        $this->actingAdmin();
        Http::fake(function (Request $request) {
            if (str_contains($request->url(), '/host/v1/site/database')) {
                return Http::response(['ok' => false, 'message' => 'not found'], 404);
            }
            if (str_contains($request->url(), '/host/v1/database/password')) {
                return Http::response(['ok' => true, 'data' => true]);
            }

            return Http::response(['ok' => true]);
        });

        $res = $this->postJson(self::BASE . '/api/sites/9/database/reset')
            ->assertOk()
            ->assertJsonPath('code', 0);

        $password = (string) $res->json('data.password');
        $this->assertSame(16, strlen($password));
        $this->assertStringContainsString('面板版本较旧', (string) $res->json('data.warning'));

        $row = SiteDatabase::query()->where('site_id', 9)->first();
        $this->assertSame($password, (string) $row->db_password);

        // 回落走旧的 database/password，且用本地记录的库名与账号定位
        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/host/v1/database/password')
            && (int) $request['id'] === 3
            && $request['name'] === 'vhost_abc123'
            && $request['password'] === $password);
    }

    public function test_reset_requires_existing_credentials(): void
    {
        $this->actingAdmin();
        Http::fake();

        SiteDatabase::query()->where('site_id', 9)->delete();

        $this->postJson(self::BASE . '/api/sites/9/database/reset')
            ->assertOk()
            ->assertJsonPath('code', 40001);
    }
}
