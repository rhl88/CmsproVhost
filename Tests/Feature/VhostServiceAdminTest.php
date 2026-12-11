<?php

namespace App\Apps\CmsproVhost\Tests\Feature;

use App\Apps\CmsproVhost\Tests\VhostTestCase;
use App\Models\ConfigItem;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;

/**
 * 服务管理页：面板信息、四个服务状态、启停动作白名单。
 */
class VhostServiceAdminTest extends VhostTestCase
{
    private const BASE = '/admin/cmspro/vhost';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAppConfigs();
        ConfigItem::where('code', 'app_cmspro_vhost_api_key')
            ->update(['value' => Crypt::encryptString('test-api-key')]);
    }

    private function fakePanel(): void
    {
        Http::fake(function (Request $request) {
            $url = $request->url();

            if (str_contains($url, '/host/v1/ping')) {
                return Http::response(['ok' => true, 'data' => [
                    'panel' => 'CmsProPC',
                    'api_version' => 3,
                    'version' => '1.4.2',
                    'os' => 'linux',
                    'root' => '/opt/cmspro',
                    'www' => '/opt/cmspro/www',
                    'php' => ['83'],
                    'status' => true,
                ]]);
            }
            if (str_contains($url, '/host/v1/php/versions')) {
                return Http::response(['ok' => true, 'data' => [
                    ['version' => '83', 'name' => 'php83', 'status' => true],
                ]]);
            }
            if (str_contains($url, '/host/v1/service/status')) {
                return Http::response(['ok' => true, 'data' => true]);
            }

            return Http::response(['ok' => true, 'data' => true]);
        });
    }

    public function test_page_renders_four_services(): void
    {
        $this->actingAdmin();
        $this->fakePanel();

        $this->get(self::BASE . '/services')
            ->assertOk()
            ->assertSee('服务管理');
    }

    public function test_status_returns_panel_info_and_services(): void
    {
        $this->actingAdmin();
        $this->fakePanel();

        $res = $this->getJson(self::BASE . '/api/services')->assertOk();

        $res->assertJsonPath('code', 0)
            ->assertJsonPath('data.online', true)
            ->assertJsonPath('data.panel.os', 'linux')
            ->assertJsonPath('data.api_url', 'http://127.0.0.1:9502')
            ->assertJsonCount(4, 'data.services');

        $keys = array_column($res->json('data.services'), 'key');
        $this->assertSame(['nginx', 'php', 'mysql', 'redis'], $keys);
    }

    public function test_action_calls_panel_admin_endpoint(): void
    {
        $this->actingAdmin();
        $this->fakePanel();

        $this->postJson(self::BASE . '/api/services/redis/restart', [])
            ->assertOk()
            ->assertJsonPath('code', 0);

        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/host/v1/service/admin')
            && $request['name'] === 'redis'
            && $request['type'] === 'restart');
    }

    public function test_unknown_service_or_action_is_rejected_by_route(): void
    {
        $this->actingAdmin();
        $this->fakePanel();

        $this->postJson(self::BASE . '/api/services/tomcat/start', [])->assertNotFound();
        $this->postJson(self::BASE . '/api/services/nginx/explode', [])->assertNotFound();
    }

    public function test_page_contains_service_settings_dialog(): void
    {
        $this->actingAdmin();
        $this->fakePanel();

        $this->get(self::BASE . '/services')
            ->assertOk()
            ->assertSee('data-config')
            ->assertSee('openSettings')
            ->assertSee('set-tabs')
            ->assertSee('loadConfig');
    }

    public function test_detail_config_log_and_load_proxy_to_panel(): void
    {
        $this->actingAdmin();
        Http::fake(function (Request $request) {
            $url = $request->url();
            if (str_contains($url, '/host/v1/service/detail')) {
                return Http::response(['ok' => true, 'data' => [
                    'name' => 'nginx', 'label' => 'Nginx', 'running' => true,
                    'port' => 80, 'config_file' => '/opt/cmspro/conf/nginx.conf',
                    'logs' => [['key' => 'error', 'label' => '错误日志', 'path' => '/opt/cmspro/logs/nginx-error.log', 'exists' => true]],
                ]]);
            }
            if (str_contains($url, '/host/v1/service/config')) {
                return Http::response(['ok' => true, 'data' => [
                    'name' => 'nginx', 'file' => '/opt/cmspro/conf/nginx.conf',
                    'content' => "worker_processes 2;\n", 'mtime' => '2026-12-11 10:00:00',
                ]]);
            }
            if (str_contains($url, '/host/v1/service/log')) {
                return Http::response(['ok' => true, 'data' => [
                    'name' => 'nginx', 'type' => 'error', 'label' => '错误日志',
                    'file' => '/opt/cmspro/logs/nginx-error.log', 'content' => "2026/12/11 error\n",
                ]]);
            }
            if (str_contains($url, '/host/v1/service/load')) {
                return Http::response(['ok' => true, 'data' => [
                    'name' => 'nginx', 'running' => true, 'processes' => 2, 'memory_mb' => 18,
                ]]);
            }

            return Http::response(['ok' => true, 'data' => true]);
        });

        $this->getJson(self::BASE . '/api/services/nginx/detail')
            ->assertOk()
            ->assertJsonPath('data.label', 'Nginx')
            ->assertJsonPath('data.port', 80);

        $this->getJson(self::BASE . '/api/services/nginx/config')
            ->assertOk()
            ->assertJsonPath('data.content', "worker_processes 2;\n");

        $this->getJson(self::BASE . '/api/services/nginx/log?type=error&lines=100')
            ->assertOk()
            ->assertJsonPath('data.label', '错误日志');

        $this->getJson(self::BASE . '/api/services/nginx/load')
            ->assertOk()
            ->assertJsonPath('data.processes', 2);
    }

    public function test_save_config_posts_content_and_reload_flag(): void
    {
        $this->actingAdmin();
        Http::fake(fn () => Http::response(['ok' => true, 'data' => [
            'name' => 'nginx', 'file' => '/opt/cmspro/conf/nginx.conf',
            'backup' => 'nginx.conf.bak-20261211120000', 'reloaded' => true,
        ]]));

        $this->postJson(self::BASE . '/api/services/nginx/config', [
            'content' => "worker_processes 4;\n",
            'reload' => 1,
        ])->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.reloaded', true);

        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/host/v1/service/config')
            && $request->method() === 'POST'
            && $request['content'] === 'worker_processes 4;'
            && $request['reload'] === true);
    }

    public function test_reload_action_is_now_allowed(): void
    {
        $this->actingAdmin();
        $this->fakePanel();

        $this->postJson(self::BASE . '/api/services/nginx/reload', [])
            ->assertOk()
            ->assertJsonPath('code', 0);

        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/host/v1/service/admin')
            && $request['name'] === 'nginx'
            && $request['type'] === 'reload');
    }
}
