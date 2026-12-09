<?php

namespace App\Apps\CmsproVhost\Tests\Feature;

use App\Apps\CmsproVhost\Models\SiteDatabase;
use App\Apps\CmsproVhost\Tests\VhostTestCase;
use App\Models\ConfigItem;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;

/**
 * 站点管理回归：列表 / 分页 / 搜索、启停删除、未配置密钥与权限拦截。
 * 全部通过 Http::fake 模拟 CmsProPC 的 /host/v1/* 接口，不依赖真实网络。
 */
class VhostSiteTest extends VhostTestCase
{
    private const BASE = '/admin/cmspro/vhost';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAppConfigs();
        $this->setApiKey('test-api-key');
    }

    private function setApiKey(string $key): void
    {
        ConfigItem::where('code', 'app_cmspro_vhost_api_key')
            ->update(['value' => $key === '' ? '' : Crypt::encryptString($key)]);
    }

    private function fakeSites(array $sites): void
    {
        Http::fake([
            '*/host/v1/site/list' => Http::response(['ok' => true, 'data' => $sites]),
            '*/host/v1/site/start' => Http::response(['ok' => true]),
            '*/host/v1/site/stop' => Http::response(['ok' => true]),
            '*/host/v1/site/delete' => Http::response(['ok' => true]),
        ]);
    }

    private function siteRows(int $count): array
    {
        $rows = [];
        for ($i = 1; $i <= $count; $i++) {
            $rows[] = [
                'id' => $i, 'name' => 'site' . $i . '.example.com',
                'path' => 'D:/CmsProPc/www/sites/site' . $i, 'status' => 1,
                'php_version' => '83', 'run_path' => 'public',
            ];
        }

        return $rows;
    }

    public function test_sites_page_requires_auth_and_renders(): void
    {
        $this->get(self::BASE . '/sites')->assertRedirect();

        $this->actingAdmin();
        $this->get(self::BASE . '/sites')
            ->assertOk()
            ->assertSee('站点管理')
            ->assertSee('域名关键字')
            ->assertSee('站点目录')
            ->assertSee('数据库（未关联）');
    }

    public function test_list_returns_sites_with_api_key_header(): void
    {
        $this->actingAdmin();
        $this->fakeSites($this->siteRows(2));

        $this->getJson(self::BASE . '/api/sites')
            ->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('count', 2)
            ->assertJsonPath('data.0.name', 'site1.example.com');

        Http::assertSent(function ($request) {
            return str_contains($request->url(), '/host/v1/site/list')
                && $request->header('X-Api-Key') === ['test-api-key'];
        });
    }

    public function test_list_supports_keyword_and_per_page(): void
    {
        $this->actingAdmin();
        $this->fakeSites($this->siteRows(25));

        $this->getJson(self::BASE . '/api/sites?per_page=10&page=2')
            ->assertOk()
            ->assertJsonPath('count', 25)
            ->assertJsonPath('data.0.id', 11);

        $this->getJson(self::BASE . '/api/sites?keyword=site3')
            ->assertOk()
            ->assertJsonPath('count', 1)
            ->assertJsonPath('data.0.name', 'site3.example.com');
    }

    public function test_start_stop_and_delete_call_panel_api(): void
    {
        $this->actingAdmin();
        $this->fakeSites([]);

        foreach (['start', 'stop', 'delete'] as $action) {
            $this->postJson(self::BASE . '/api/sites/7/' . $action, ['domain' => 'demo.example.com'])
                ->assertOk()
                ->assertJsonPath('code', 0);
        }

        foreach (['start', 'stop', 'delete'] as $action) {
            Http::assertSent(function ($request) use ($action) {
                return str_contains($request->url(), '/host/v1/site/' . $action)
                    && (int) ($request->data()['siteid'] ?? 0) === 7;
            });
        }
    }

    public function test_delete_without_options_keeps_directory_and_database(): void
    {
        $this->actingAdmin();
        $this->fakeSites([]);

        $this->postJson(self::BASE . '/api/sites/7/delete', ['domain' => 'demo.example.com'])
            ->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.dir_removed', null)
            ->assertJsonPath('data.database_dropped', false);

        Http::assertSent(function ($request) {
            return str_contains($request->url(), '/host/v1/site/delete')
                && ($request->data()['delete_dir'] ?? false) === false;
        });
        Http::assertNotSent(fn ($request) => str_contains($request->url(), '/host/v1/database/delete'));
    }

    public function test_delete_with_directory_and_database_drops_both(): void
    {
        $this->actingAdmin();
        $migration = require __DIR__ . '/../../Migrations/2026_12_08_000001_create_app_cmspro_vhost_site_databases_table.php';
        $migration->up();

        SiteDatabase::create([
            'site_id' => 7,
            'domain' => 'demo.example.com',
            'db_name' => 'vhost_demo',
            'db_user' => 'vhost_demo',
            'db_password' => 'secret',
            'db_record_id' => 88,
        ]);

        Http::fake([
            '*/host/v1/site/delete' => Http::response(['ok' => true, 'data' => ['dir_removed' => true]]),
            '*/host/v1/database/delete' => Http::response(['ok' => true]),
        ]);

        $this->postJson(self::BASE . '/api/sites/7/delete', [
            'domain' => 'demo.example.com',
            'delete_dir' => true,
            'drop_database' => true,
        ])
            ->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.dir_removed', true)
            ->assertJsonPath('data.database_dropped', true);

        Http::assertSent(function ($request) {
            return str_contains($request->url(), '/host/v1/database/delete')
                && (int) ($request->data()['id'] ?? 0) === 88;
        });
        Http::assertSent(function ($request) {
            return str_contains($request->url(), '/host/v1/site/delete')
                && ($request->data()['delete_dir'] ?? false) === true;
        });
        $this->assertNull(SiteDatabase::where('site_id', 7)->first());
    }

    public function test_delete_database_requires_resolvable_panel_record(): void
    {
        $this->actingAdmin();
        $this->fakeSites([]);

        $this->postJson(self::BASE . '/api/sites/7/delete', [
            'drop_database' => true,
        ])
            ->assertOk()
            ->assertJsonPath('code', 40001);

        Http::assertNotSent(fn ($request) => str_contains($request->url(), '/host/v1/site/delete'));
        Http::assertNotSent(fn ($request) => str_contains($request->url(), '/host/v1/database/delete'));
    }

    public function test_list_without_api_key_returns_friendly_error(): void
    {
        $this->actingAdmin();
        $this->setApiKey('');
        $this->fakeSites([]);

        $this->getJson(self::BASE . '/api/sites')
            ->assertOk()
            ->assertJsonPath('code', 50001)
            ->assertJsonPath('message', '尚未配置接口密钥，请先到「应用设置 → 连接设置」填写');
    }

    public function test_invalid_site_id_is_rejected(): void
    {
        $this->actingAdmin();
        $this->fakeSites([]);

        $this->postJson(self::BASE . '/api/sites/abc/start', [])
            ->assertStatus(404);
    }

    public function test_api_requires_auth(): void
    {
        $this->fakeSites([]);
        $this->getJson(self::BASE . '/api/sites')->assertStatus(401);
        $this->postJson(self::BASE . '/api/sites/1/start', [])->assertStatus(401);
    }
}
