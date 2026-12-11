<?php

namespace App\Apps\CmsproVhost\Tests\Feature;

use App\Apps\CmsproVhost\Tests\VhostTestCase;
use App\Models\ConfigItem;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;

/**
 * 站点管理增改：新增、编辑（PHP 版本 / 运行目录）、元信息接口与参数校验。
 */
class VhostSiteCrudTest extends VhostTestCase
{
    private const BASE = '/admin/cmspro/vhost';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAppConfigs();
        ConfigItem::where('code', 'app_cmspro_vhost_api_key')
            ->update(['value' => Crypt::encryptString('test-api-key')]);
    }

    public function test_store_creates_site_and_normalizes_windows_path(): void
    {
        $this->actingAdmin();
        Http::fake([
            '*/host/v1/site/add' => Http::response(['ok' => true, 'data' => ['siteId' => 21]]),
        ]);

        $this->postJson(self::BASE . '/api/sites', [
            'domain' => 'demo.example.com',
            'path' => 'D:\\www\\demo.example.com\\',
            'php_version' => '83',
            'ps' => '测试站点',
        ])->assertOk()->assertJsonPath('code', 0)->assertJsonPath('data.siteId', 21);

        Http::assertSent(function ($request) {
            return str_contains($request->url(), '/host/v1/site/add')
                && $request['domain'] === 'demo.example.com'
                && $request['path'] === 'D:/www/demo.example.com'
                && $request['php_version'] === '83'
                && $request['ps'] === '测试站点';
        });
    }

    public function test_store_falls_back_to_preferred_php_when_empty(): void
    {
        $this->actingAdmin();
        Http::fake([
            '*/host/v1/site/add' => Http::response(['ok' => true, 'data' => ['siteId' => 5]]),
        ]);

        $this->postJson(self::BASE . '/api/sites', [
            'domain' => 'a.example.com',
            'path' => 'D:/www/a.example.com',
            'php_version' => '',
        ])->assertOk()->assertJsonPath('code', 0);

        Http::assertSent(fn ($request) => $request['php_version'] === '83');
    }

    public function test_store_accepts_linux_absolute_path(): void
    {
        $this->actingAdmin();
        Http::fake([
            '*/host/v1/site/add' => Http::response(['ok' => true, 'data' => ['siteId' => 31]]),
        ]);

        $this->postJson(self::BASE . '/api/sites', [
            'domain' => 'lin.example.com',
            'path' => '//www//lin.example.com/',
            'php_version' => '83',
        ])->assertOk()->assertJsonPath('code', 0)->assertJsonPath('data.siteId', 31);

        Http::assertSent(fn ($request) => str_contains($request->url(), '/host/v1/site/add')
            && $request['path'] === '/www/lin.example.com');
    }

    public function test_store_rejects_relative_path(): void
    {
        $this->actingAdmin();
        Http::fake();

        $this->postJson(self::BASE . '/api/sites', [
            'domain' => 'demo.example.com',
            'path' => 'www/demo',
        ])->assertOk()->assertJsonPath('code', 40001);

        Http::assertNothingSent();
    }

    public function test_store_rejects_path_traversal_and_root(): void
    {
        $this->actingAdmin();
        Http::fake();

        foreach (['/www/../etc', '/', 'D:/', 'D:\\'] as $path) {
            $this->postJson(self::BASE . '/api/sites', [
                'domain' => 'demo.example.com',
                'path' => $path,
            ])->assertOk()->assertJsonPath('code', 40001);
        }

        Http::assertNothingSent();
    }

    public function test_store_rejects_invalid_domain(): void
    {
        $this->actingAdmin();
        Http::fake();

        $this->postJson(self::BASE . '/api/sites', [
            'domain' => 'http://demo.example.com',
            'path' => 'D:/www/demo',
        ])->assertStatus(422);

        Http::assertNothingSent();
    }

    public function test_update_sets_php_version_and_run_path(): void
    {
        $this->actingAdmin();
        Http::fake([
            '*/host/v1/site/php-version' => Http::response(['ok' => true]),
            '*/host/v1/site/run-path' => Http::response(['ok' => true]),
        ]);

        $this->putJson(self::BASE . '/api/sites/9', [
            'php_version' => '82',
            'run_path' => 'public/',
        ])->assertOk()->assertJsonPath('code', 0);

        Http::assertSent(fn ($request) => str_contains($request->url(), '/host/v1/site/php-version')
            && (int) $request['siteid'] === 9
            && $request['version'] === '82');

        Http::assertSent(fn ($request) => str_contains($request->url(), '/host/v1/site/run-path')
            && (int) $request['siteid'] === 9
            && $request['path'] === '/public');
    }

    public function test_update_without_changes_is_rejected(): void
    {
        $this->actingAdmin();
        Http::fake();

        $this->putJson(self::BASE . '/api/sites/9', [
            'php_version' => '',
            'run_path' => '',
        ])->assertOk()->assertJsonPath('code', 40001);

        Http::assertNothingSent();
    }

    public function test_list_normalizes_linux_site_row_fields(): void
    {
        $this->actingAdmin();
        Http::fake([
            '*/host/v1/site/list' => Http::response(['ok' => true, 'data' => [
                [
                    'id' => 7,
                    'name' => 'lin.example.com',
                    'path' => '/www/lin.example.com',
                    'status' => '1',
                    'ps' => '',
                    'addtime' => '',
                    'runPath' => '/public',
                    'php' => '83',
                    'domains' => ['lin.example.com'],
                    'siteName' => 'lin',
                ],
                [
                    'id' => 8,
                    'name' => 'off.example.com',
                    'path' => '/www/off.example.com',
                    'status' => '0',
                    'runPath' => '/',
                    'php' => '83',
                ],
            ]]),
        ]);

        $this->getJson(self::BASE . '/api/sites')
            ->assertOk()
            ->assertJsonPath('data.0.status', 1)
            ->assertJsonPath('data.0.php_version', '83')
            ->assertJsonPath('data.0.run_path', '/public')
            ->assertJsonPath('data.1.status', 0);
    }

    public function test_site_page_shows_manage_action_label(): void
    {
        $this->actingAdmin();

        $this->get(self::BASE . '/sites')
            ->assertOk()
            ->assertSee('>管理</a>', false)
            // 管理弹层允许最大化/还原
            ->assertSee('maxmin: true', false);
    }

    public function test_meta_returns_php_versions_and_sites_path(): void
    {
        $this->actingAdmin();
        Http::fake([
            '*/host/v1/php/versions' => Http::response(['ok' => true, 'data' => [
                ['version' => '83', 'name' => 'PHP 8.3', 'status' => true],
                ['version' => '00', 'name' => '占位', 'status' => true],
            ]]),
            '*/host/v1/sites-path' => Http::response(['ok' => true, 'data' => 'D:/CmsProPc/www']),
        ]);

        $this->getJson(self::BASE . '/api/sites/meta')
            ->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.sites_path', 'D:/CmsProPc/www')
            ->assertJsonPath('data.preferred_php', '83')
            ->assertJsonPath('data.php_versions.0.version', '83')
            ->assertJsonCount(1, 'data.php_versions');
    }

    public function test_meta_degrades_when_panel_unreachable(): void
    {
        $this->actingAdmin();
        Http::fake([
            '*/host/v1/php/versions' => Http::response(['ok' => false, 'message' => '未开启'], 403),
        ]);

        $this->getJson(self::BASE . '/api/sites/meta')
            ->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.php_versions', []);
    }

    public function test_meta_reports_linux_panel_os(): void
    {
        $this->actingAdmin();
        Http::fake([
            '*/host/v1/ping' => Http::response(['ok' => true, 'data' => ['os' => 'linux']]),
            '*/host/v1/php/versions' => Http::response(['ok' => true, 'data' => [
                ['version' => '83', 'name' => 'php83', 'status' => true],
            ]]),
            '*/host/v1/sites-path' => Http::response(['ok' => true, 'data' => '/www/sites']),
        ]);

        $this->getJson(self::BASE . '/api/sites/meta')
            ->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.os', 'linux')
            ->assertJsonPath('data.sites_path', '/www/sites');
    }

    public function test_meta_infers_linux_os_from_sites_path_when_ping_fails(): void
    {
        $this->actingAdmin();
        Http::fake([
            '*/host/v1/ping' => Http::response(['ok' => false, 'message' => '未开启'], 403),
            '*/host/v1/php/versions' => Http::response(['ok' => true, 'data' => []]),
            '*/host/v1/sites-path' => Http::response(['ok' => true, 'data' => '/www/sites']),
        ]);

        $this->getJson(self::BASE . '/api/sites/meta')
            ->assertOk()
            ->assertJsonPath('data.os', 'linux');
    }

    public function test_meta_prefers_configured_site_root_over_panel_path(): void
    {
        $this->actingAdmin();
        ConfigItem::where('code', 'app_cmspro_vhost_site_root')->update(['value' => 'E:\\wwwroot']);

        Http::fake([
            '*/host/v1/php/versions' => Http::response(['ok' => true, 'data' => []]),
            '*/host/v1/sites-path' => Http::response(['ok' => true, 'data' => 'D:/CmsProPc/www']),
        ]);

        $this->getJson(self::BASE . '/api/sites/meta')
            ->assertOk()
            ->assertJsonPath('data.site_root', 'E:\\wwwroot')
            ->assertJsonPath('data.sites_path', 'D:/CmsProPc/www');
    }
}
