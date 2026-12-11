<?php

namespace App\Apps\CmsproVhost\Tests\Feature;

use App\Apps\CmsproFilemanager\Services\SettingService;
use App\Apps\CmsproVhost\Tests\VhostTestCase;
use App\Enums\AppStatus;
use App\Models\AppModel;
use App\Models\ConfigGroup;
use App\Models\ConfigItem;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;

/**
 * 站点文件入口：文件管理器应用安装/启用状态与跨目录开关的前置校验。
 */
class VhostSiteFilesTest extends VhostTestCase
{
    private const BASE = '/admin/cmspro/vhost';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAppConfigs();
        ConfigItem::where('code', 'app_cmspro_vhost_api_key')
            ->update(['value' => Crypt::encryptString('test-api-key')]);

        // SettingService 用静态缓存跨测试保留，必须每次重置，否则跨目录开关读到上一个用例的值
        SettingService::flushCache();
    }

    private function fakeSite(string $path = 'D:/www/demo.example.com'): void
    {
        Http::fake([
            '*/host/v1/site/list' => Http::response(['ok' => true, 'data' => [[
                'id' => 9,
                'name' => 'demo.example.com',
                'path' => $path,
                'status' => 1,
                'php_version' => '83',
                'run_path' => '/',
                'ps' => '',
            ]]]),
        ]);
    }

    private function installFilemanager(?AppStatus $status = null): void
    {
        AppModel::create([
            'app_id' => 'cmspro.filemanager',
            'name' => '文件管理器',
            'version' => '1.3.4',
            'status' => $status ?? AppStatus::ENABLED,
        ]);
    }

    private function enableCross(string $permissions = 'view'): void
    {
        $this->configItem('app_cmspro.filemanager_cross_deploy', '1');
        $this->configItem('app_cmspro.filemanager_cross_permissions', $permissions);
        SettingService::flushCache();
    }

    private function configItem(string $code, string $value): void
    {
        // config_items 的 group_id 非空，按文件管理器的配置组播种
        $groupId = ConfigGroup::firstOrCreate(
            ['code' => 'filemanager_settings'],
            ['name' => '文件管理器设置', 'app_id' => 'cmspro.filemanager', 'sort' => 0, 'status' => 1]
        )->id;

        ConfigItem::updateOrCreate(
            ['group_id' => $groupId, 'code' => $code],
            ['name' => $code, 'value' => $value, 'status' => 1]
        );
    }

    /** 断言接口返回的错误码、提示关键字与可选的跳转地址 */
    private function assertError(int $code, string $keyword, ?string $actionUrl = null): void
    {
        $json = $this->getJson(self::BASE . '/api/sites/9/files')->assertOk()->json();

        $this->assertSame($code, $json['code'], '返回码不符：' . ($json['message'] ?? ''));
        $this->assertStringContainsString($keyword, (string) ($json['message'] ?? ''));

        if ($actionUrl !== null) {
            $this->assertSame($actionUrl, $json['data']['action_url'] ?? null);
        }
    }

    public function test_rejects_when_filemanager_not_installed(): void
    {
        $this->actingAdmin();
        $this->fakeSite();

        $this->assertError(40002, '未安装「文件管理器」', '/admin/apps');
    }

    public function test_rejects_when_filemanager_installed_but_disabled(): void
    {
        $this->actingAdmin();
        $this->fakeSite();
        $this->installFilemanager(AppStatus::DISABLED);

        $this->assertError(40002, '未启用', '/admin/apps');
    }

    public function test_rejects_outside_root_when_cross_directory_disabled(): void
    {
        $this->actingAdmin();
        $this->fakeSite('D:/www/demo.example.com');
        $this->installFilemanager();
        // 文件管理器 1.3.2 起跨目录默认开启，这里显式关闭以覆盖「跨目录禁用」分支
        $this->configItem('app_cmspro.filemanager_cross_deploy', '0');
        SettingService::flushCache();

        $this->assertError(40003, '跨目录', '/admin/cmspro/filemanager/settings');
    }

    public function test_rejects_when_cross_view_permission_missing(): void
    {
        $this->actingAdmin();
        $this->fakeSite('D:/www/demo.example.com');
        $this->installFilemanager();
        $this->enableCross('edit,create');

        $this->assertError(40003, '「查看」权限未开启', '/admin/cmspro/filemanager/settings');
    }

    public function test_returns_cross_mode_url_when_ready(): void
    {
        $this->actingAdmin();
        $this->fakeSite('D:/www/demo.example.com');
        $this->installFilemanager();
        $this->enableCross('view');

        $this->getJson(self::BASE . '/api/sites/9/files')
            ->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.mode', 'cross')
            ->assertJsonPath('data.url', '/admin/cmspro/filemanager/files?path=' . rawurlencode('D:/www/demo.example.com'));
    }

    public function test_returns_relative_url_when_site_inside_filemanager_root(): void
    {
        $this->actingAdmin();
        $this->fakeSite(str_replace('\\', '/', base_path()) . '/public');
        $this->installFilemanager();

        $this->getJson(self::BASE . '/api/sites/9/files')
            ->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.mode', 'root')
            ->assertJsonPath('data.url', '/admin/cmspro/filemanager/files?path=public');
    }

    public function test_site_page_has_files_action(): void
    {
        $this->actingAdmin();

        $this->get(self::BASE . '/sites')
            ->assertOk()
            ->assertSee('lay-event="files"', false);
    }
}
