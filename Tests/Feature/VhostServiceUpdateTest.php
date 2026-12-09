<?php

namespace App\Apps\CmsproVhost\Tests\Feature;

use App\Apps\CmsproVhost\Tests\VhostTestCase;
use App\Models\ConfigItem;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;

/**
 * 服务管理页：面板自身与环境组件的版本检查、在线更新接口。
 */
class VhostServiceUpdateTest extends VhostTestCase
{
    private const BASE = '/admin/cmspro/vhost';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAppConfigs();
        ConfigItem::where('code', 'app_cmspro_vhost_api_key')
            ->update(['value' => Crypt::encryptString('test-api-key')]);
    }

    /**
     * @param  bool  $panelUpgradeOk  面板升级接口是否成功
     */
    private function fakeUpdates(bool $panelUpgradeOk = true): void
    {
        Http::fake(function (Request $request) use ($panelUpgradeOk) {
            $url = $request->url();

            // 顺序敏感：/host/v1/panel/update 与 /host/v1/panel/upgrade 前缀不同，先判 upgrade
            if (str_contains($url, '/host/v1/panel/upgrade')) {
                if (! $panelUpgradeOk) {
                    return Http::response(['ok' => false, 'message' => '下载安装包失败：HTTP 404']);
                }

                return Http::response(['ok' => true, 'data' => ['message' => '已开始升级，面板会自动重启']]);
            }
            if (str_contains($url, '/host/v1/panel/update')) {
                return Http::response(['ok' => true, 'data' => [
                    'ok' => true,
                    'current' => '1.0.1',
                    'latest' => '1.0.2',
                    'hasUpdate' => true,
                    'fileName' => 'CmsProPC-1.0.2.exe',
                    'fileSize' => 8188416,
                    'changelog' => '修复若干问题',
                    'platform' => 'linux-amd64',
                    'server' => 'https://www.cmspro.cn',
                    'message' => '',
                ]]);
            }
            if (str_contains($url, '/host/v1/components/update')) {
                return Http::response(['ok' => true, 'data' => [
                    'server' => 'https://www.cmspro.cn',
                    'platform' => 'linux-amd64',
                    'items' => [
                        ['key' => 'mysql', 'label' => 'MySQL', 'current' => '8.0.28', 'latest' => '8.0.46', 'hasUpdate' => true, 'fileName' => 'MySQL.tar.gz', 'fileSize' => 1024],
                        ['key' => 'redis', 'label' => 'Redis', 'current' => '7.2.5', 'latest' => '7.2.5', 'hasUpdate' => false],
                        // 非服务管理页组件，应被控制器过滤掉
                        ['key' => 'tomcat', 'label' => 'Tomcat', 'hasUpdate' => true],
                    ],
                    'message' => '',
                ]]);
            }
            if (str_contains($url, '/host/v1/components/upgrade')) {
                return Http::response(['ok' => true, 'data' => ['message' => 'MySQL 已更新到 v8.0.46']]);
            }

            return Http::response(['ok' => true, 'data' => true]);
        });
    }

    public function test_updates_returns_panel_and_whitelisted_components(): void
    {
        $this->actingAdmin();
        $this->fakeUpdates();

        $res = $this->getJson(self::BASE . '/api/services/updates')->assertOk();

        $res->assertJsonPath('code', 0)
            ->assertJsonPath('data.panel.current', '1.0.1')
            ->assertJsonPath('data.panel.latest', '1.0.2')
            ->assertJsonPath('data.panel.hasUpdate', true)
            ->assertJsonPath('data.panel.fileName', 'CmsProPC-1.0.2.exe')
            ->assertJsonPath('data.server', 'https://www.cmspro.cn')
            ->assertJsonCount(2, 'data.components');

        $keys = array_column($res->json('data.components'), 'key');
        $this->assertSame(['mysql', 'redis'], $keys);
        $this->assertSame(true, $res->json('data.components.0.hasUpdate'));
    }

    public function test_panel_upgrade_calls_panel_endpoint(): void
    {
        $this->actingAdmin();
        $this->fakeUpdates();

        $this->postJson(self::BASE . '/api/services/panel/upgrade', [])
            ->assertOk()
            ->assertJsonPath('code', 0);

        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/host/v1/panel/upgrade')
            && $request->method() === 'POST');
    }

    public function test_component_upgrade_calls_panel_endpoint_with_key(): void
    {
        $this->actingAdmin();
        $this->fakeUpdates();

        $this->postJson(self::BASE . '/api/services/mysql/upgrade', [])
            ->assertOk()
            ->assertJsonPath('code', 0);

        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/host/v1/components/upgrade')
            && $request['key'] === 'mysql');
    }

    public function test_panel_upgrade_failure_is_reported_as_error(): void
    {
        $this->actingAdmin();
        $this->fakeUpdates(false);

        $res = $this->postJson(self::BASE . '/api/services/panel/upgrade', [])->assertOk();

        $res->assertJsonPath('code', 50001);
        $this->assertStringContainsString('下载安装包失败', (string) $res->json('message'));
    }

    public function test_upgrade_route_only_accepts_four_services(): void
    {
        $this->actingAdmin();
        $this->fakeUpdates();

        $this->postJson(self::BASE . '/api/services/tomcat/upgrade', [])->assertNotFound();
    }
}
