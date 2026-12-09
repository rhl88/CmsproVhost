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
        $this->postJson(self::BASE . '/api/services/nginx/reload', [])->assertNotFound();
    }
}
