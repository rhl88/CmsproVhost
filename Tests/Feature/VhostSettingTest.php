<?php

namespace App\Apps\CmsproVhost\Tests\Feature;

use App\Apps\CmsproVhost\Tests\VhostTestCase;
use App\Models\ConfigItem;
use Illuminate\Support\Facades\Crypt;

/**
 * 应用设置页与读写接口回归。
 *
 * 覆盖：页面渲染与鉴权、默认值读取、合法保存、非法载荷拦截（含普通 post()
 * 返回 JSON 而非 302）、越权字段忽略与失败时原记录不变。
 */
class VhostSettingTest extends VhostTestCase
{
    private const BASE = '/admin/cmspro/vhost';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAppConfigs();
    }

    private function value(string $key): string
    {
        return (string) ConfigItem::where('code', 'app_cmspro_vhost_' . $key)->value('value');
    }

    // ══ 页面 ══════════════════════════════════════════════════════

    public function test_settings_page_requires_admin_auth(): void
    {
        $this->get(self::BASE . '/settings')->assertRedirect();
    }

    public function test_settings_page_renders(): void
    {
        $this->actingAdmin();

        $this->get(self::BASE . '/settings')
            ->assertOk()
            ->assertSee('应用设置')
            ->assertSee('连接设置')
            ->assertSee('调用设置')
            ->assertSee('网站路径')
            ->assertSee('field-tips');
    }

    // ══ 读取 ══════════════════════════════════════════════════════

    public function test_get_config_returns_manifest_defaults(): void
    {
        $this->actingAdmin();

        $this->getJson(self::BASE . '/api/settings')
            ->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.config.default_api_url', 'http://127.0.0.1:9502')
            ->assertJsonPath('data.config.timeout', '30')
            ->assertJsonPath('data.config.retry', '1')
            ->assertJsonPath('data.config.preferred_php', '83');
    }

    public function test_get_config_requires_auth(): void
    {
        // auth:admin 未登录由中间件返回 401，登录但无权限才走控制器的 403
        $this->getJson(self::BASE . '/api/settings')->assertStatus(401);
    }

    // ══ 写入 ══════════════════════════════════════════════════════

    public function test_save_config_persists_all_fields(): void
    {
        $this->actingAdmin();

        $this->postJson(self::BASE . '/api/settings', [
            'default_api_url' => 'http://192.168.1.20:9502',
            'timeout' => 60,
            'retry' => 2,
            'preferred_php' => '84',
        ])->assertOk()->assertJsonPath('code', 0);

        $this->assertSame('http://192.168.1.20:9502', $this->value('default_api_url'));
        $this->assertSame('60', $this->value('timeout'));
        $this->assertSame('2', $this->value('retry'));
        $this->assertSame('84', $this->value('preferred_php'));
    }

    public function test_save_config_rejects_invalid_api_url(): void
    {
        $this->actingAdmin();

        $this->postJson(self::BASE . '/api/settings', [
            'default_api_url' => 'not-a-url',
        ])->assertOk()->assertJsonPath('code', 40001);

        $this->assertSame('http://127.0.0.1:9502', $this->value('default_api_url'));
    }

    public function test_save_config_rejects_empty_required_values_and_keeps_original(): void
    {
        $this->actingAdmin();

        $this->postJson(self::BASE . '/api/settings', [
            'default_api_url' => 'http://10.0.0.8:9502', 'timeout' => 45, 'retry' => 3, 'preferred_php' => '82',
        ])->assertOk()->assertJsonPath('code', 0);

        foreach (['timeout' => '', 'retry' => '', 'preferred_php' => ''] as $field => $bad) {
            $this->postJson(self::BASE . '/api/settings', [$field => $bad])
                ->assertOk()
                ->assertJsonPath('code', 40001);
        }

        $this->assertSame('45', $this->value('timeout'));
        $this->assertSame('3', $this->value('retry'));
        $this->assertSame('82', $this->value('preferred_php'));
    }

    public function test_save_config_allows_valid_zero_retry(): void
    {
        $this->actingAdmin();

        $this->postJson(self::BASE . '/api/settings', ['retry' => 0])
            ->assertOk()->assertJsonPath('code', 0);
        $this->assertSame('0', $this->value('retry'));
    }

    public function test_save_config_persists_site_root_with_backslashes(): void
    {
        $this->actingAdmin();

        $this->postJson(self::BASE . '/api/settings', ['site_root' => 'E:\\wwwroot'])
            ->assertOk()->assertJsonPath('code', 0);

        $this->assertSame('E:\\wwwroot', $this->value('site_root'));

        $this->getJson(self::BASE . '/api/settings')
            ->assertJsonPath('data.config.site_root', 'E:\\wwwroot');
    }

    public function test_save_config_trims_trailing_separator_of_site_root(): void
    {
        $this->actingAdmin();

        $this->postJson(self::BASE . '/api/settings', ['site_root' => 'E:\\wwwroot\\'])
            ->assertOk()->assertJsonPath('code', 0);

        $this->assertSame('E:\\wwwroot', $this->value('site_root'));
    }

    public function test_save_config_rejects_relative_site_root(): void
    {
        $this->actingAdmin();

        $this->postJson(self::BASE . '/api/settings', ['site_root' => 'wwwroot/sites'])
            ->assertOk()->assertJsonPath('code', 40001);

        $this->assertSame('', $this->value('site_root'));
    }

    public function test_save_config_ignores_unknown_keys(): void
    {
        $this->actingAdmin();

        $this->postJson(self::BASE . '/api/settings', [
            'timeout' => 90,
            'unknown_field' => 'should-not-be-saved',
        ])->assertOk()->assertJsonPath('code', 0);

        $this->assertNull(ConfigItem::where('code', 'app_cmspro_vhost_unknown_field')->first());
        $this->assertSame('90', $this->value('timeout'));
    }

    public function test_api_key_is_encrypted_at_rest_and_plain_on_read(): void
    {
        $this->actingAdmin();

        $this->postJson(self::BASE . '/api/settings', ['api_key' => 'secret-key-123'])
            ->assertOk()
            ->assertJsonPath('code', 0);

        $stored = (string) ConfigItem::where('code', 'app_cmspro_vhost_api_key')->value('value');
        $this->assertNotSame('secret-key-123', $stored);
        $this->assertSame('secret-key-123', Crypt::decryptString($stored));
        $this->getJson(self::BASE . '/api/settings')
            ->assertJsonPath('data.config.api_key', 'secret-key-123');
    }

    /** 常见问题第 1 章回归：普通 post() 不带 JSON Accept 头时不得 302 */
    public function test_plain_post_validation_returns_json_not_redirect(): void
    {
        $this->actingAdmin();

        $response = $this->post(self::BASE . '/api/settings', ['timeout' => 'abc']);

        $this->assertFalse($response->isRedirection());
        $this->assertSame(422, $response->status());
        $this->assertIsArray(json_decode($response->getContent(), true));
    }
}
