<?php

namespace App\Apps\CmsproVhost\Tests\Feature;

use App\Apps\CmsproVhost\Tests\VhostTestCase;
use App\Models\ConfigItem;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;

/**
 * 站点管理详情页：页面渲染、详情聚合、域名差集同步、伪静态与 SSL 保存。
 */
class VhostSiteManageTest extends VhostTestCase
{
    private const BASE = '/admin/cmspro/vhost';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAppConfigs();
        ConfigItem::where('code', 'app_cmspro_vhost_api_key')
            ->update(['value' => Crypt::encryptString('test-api-key')]);
    }

    private function site(): array
    {
        return [
            'id' => 9,
            'name' => 'demo.example.com',
            'path' => 'D:/www/demo.example.com',
            'status' => 1,
            'php_version' => '83',
            'run_path' => '/',
            'ps' => '',
        ];
    }

    /** @param array<int, array<string, mixed>> $domains */
    private function fakePanel(array $domains = []): void
    {
        Http::fake(function (Request $request) use ($domains) {
            $url = $request->url();

            if (str_contains($url, '/host/v1/site/list')) {
                return Http::response(['ok' => true, 'data' => [$this->site()]]);
            }
            if (str_contains($url, '/host/v1/site/domains')) {
                return Http::response(['ok' => true, 'data' => $domains]);
            }
            if (str_contains($url, '/host/v1/site/domain/add') || str_contains($url, '/host/v1/site/domain/delete')) {
                return Http::response(['ok' => true]);
            }
            if (str_contains($url, '/host/v1/site/rewrite')) {
                return Http::response(['ok' => true, 'data' => 'location / { try_files $uri $uri/ /index.php; }']);
            }
            if (str_contains($url, '/host/v1/site/ssl')) {
                return Http::response(['ok' => true, 'data' => ['status' => true, 'key' => 'KEY', 'cert' => 'CERT']]);
            }

            return Http::response(['ok' => true]);
        });
    }

    public function test_manage_page_renders_site(): void
    {
        $this->actingAdmin();
        $this->fakePanel();

        $this->get(self::BASE . '/sites/manage?id=9')
            ->assertOk()
            ->assertSee('demo.example.com')
            ->assertSee('域名管理')
            ->assertSee('runPathList', false)
            ->assertSee('rewriteHint', false)
            ->assertSee('伪静态')
            // 站点设置交互：子域名可输可选、SSL 分 Tab、默认文档/防盗链前端预置默认值
            ->assertSee('bindDomainList', false)
            ->assertSee('lay-filter="sslTab"', false)
            ->assertSee('DEFAULT_DOCS', false)
            ->assertSee('HOTLINK_DEFAULT_EXTS', false)
            ->assertSee('btnPickPath', false)
            ->assertSee('dpTree', false)
            ->assertSee('bindTpl', false)
            ->assertSee('btnBindTplApply', false)
            ->assertSee('templateOptionsHtml', false)
            // 面板已把伪静态文件改成 server 级 include，提示不能再声称「只能写 location 内指令」
            ->assertDontSee('include 在 location / 内', false)
            ->assertSee('server 级片段', false);
    }

    public function test_directories_lists_site_subfolders(): void
    {
        $this->actingAdmin();
        Http::fake(function (Request $request) {
            if (str_contains($request->url(), '/host/v1/site/list')) {
                return Http::response(['ok' => true, 'data' => [$this->site()]]);
            }
            if (str_contains($request->url(), '/host/v1/files/list')) {
                return Http::response(['ok' => true, 'data' => [
                    'path' => 'D:/www/demo.example.com',
                    'items' => [
                        ['name' => 'public', 'is_dir' => true],
                        ['name' => 'index.php', 'is_dir' => false],
                        ['name' => 'logs', 'is_dir' => true],
                        ['name' => '..', 'is_dir' => true],
                    ],
                ]]);
            }

            return Http::response(['ok' => true]);
        });

        $res = $this->getJson(self::BASE . '/api/sites/9/directories')
            ->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.path', 'D:/www/demo.example.com');

        $this->assertSame(['/', '/logs', '/public'], array_column($res->json('data.items'), 'name'));

        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/host/v1/files/list')
            && str_contains($request->url(), 'demo.example.com'));
    }

    public function test_directories_returns_warning_when_panel_fails(): void
    {
        $this->actingAdmin();
        Http::fake(function (Request $request) {
            if (str_contains($request->url(), '/host/v1/site/list')) {
                return Http::response(['ok' => true, 'data' => [$this->site()]]);
            }

            return Http::response(['ok' => false, 'message' => 'boom'], 500);
        });

        $res = $this->getJson(self::BASE . '/api/sites/9/directories')
            ->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.items.0.name', '/');

        $this->assertNotSame('', (string) $res->json('data.warning'));
    }

    public function test_browse_directories_returns_only_dirs_and_parent(): void
    {
        $this->actingAdmin();
        Http::fake(function (Request $request) {
            if (str_contains($request->url(), '/host/v1/site/list')) {
                return Http::response(['ok' => true, 'data' => [$this->site()]]);
            }
            if (str_contains($request->url(), '/host/v1/files/list')) {
                return Http::response(['ok' => true, 'data' => [
                    'path' => '/www',
                    'items' => [
                        ['name' => 'public', 'path' => '/www/public', 'is_dir' => true],
                        ['name' => 'index.php', 'path' => '/www/index.php', 'is_dir' => false],
                        ['name' => 'logs', 'path' => '/www/logs', 'is_dir' => true],
                        ['name' => '..', 'is_dir' => true],
                    ],
                ]]);
            }

            return Http::response(['ok' => true]);
        });

        $res = $this->getJson(self::BASE . '/api/sites/9/browse-dirs?path=' . urlencode('/www'))
            ->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.path', '/www')
            ->assertJsonPath('data.parent', '/')
            ->assertJsonPath('data.items.0.name', 'logs')
            ->assertJsonPath('data.items.1.name', 'public')
            ->assertJsonPath('data.items.1.path', '/www/public');

        $this->assertCount(2, $res->json('data.items'));
        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/host/v1/files/list')
            && str_contains($request->url(), 'path=%2Fwww'));
    }

    public function test_browse_directories_rejects_invalid_absolute_path(): void
    {
        $this->actingAdmin();
        $this->fakePanel();

        $this->getJson(self::BASE . '/api/sites/9/browse-dirs?path=relative/path')
            ->assertOk()
            ->assertJsonPath('code', 40001);

        Http::assertNotSent(fn (Request $request) => str_contains($request->url(), '/host/v1/files/list'));
    }

    public function test_manage_page_404_for_unknown_site(): void
    {
        $this->actingAdmin();
        $this->fakePanel();

        $this->get(self::BASE . '/sites/manage?id=999')->assertNotFound();
    }

    public function test_detail_returns_domains_rewrite_and_ssl(): void
    {
        $this->actingAdmin();
        $this->fakePanel([['id' => 1, 'pid' => 9, 'name' => 'a.example.com']]);

        $this->getJson(self::BASE . '/api/sites/9/detail')
            ->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.site.name', 'demo.example.com')
            ->assertJsonPath('data.domains.0.name', 'a.example.com')
            ->assertJsonPath('data.rewrite', 'location / { try_files $uri $uri/ /index.php; }')
            ->assertJsonPath('data.ssl.status', true);
    }

    public function test_sync_domains_adds_and_removes_by_diff(): void
    {
        $this->actingAdmin();
        $this->fakePanel([
            ['id' => 1, 'pid' => 9, 'name' => 'a.example.com'],
            ['id' => 2, 'pid' => 9, 'name' => 'b.example.com'],
        ]);

        $this->postJson(self::BASE . '/api/sites/9/domains', [
            'domains' => ['b.example.com', 'c.example.com'],
        ])->assertOk()->assertJsonPath('code', 0);

        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/host/v1/site/domain/delete')
            && $request['domain'] === 'a.example.com');

        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/host/v1/site/domain/add')
            && $request['domain'] === 'c.example.com');

        Http::assertNotSent(function (Request $request) {
            $url = $request->url();
            if (! str_contains($url, '/host/v1/site/domain/add') && ! str_contains($url, '/host/v1/site/domain/delete')) {
                return false;
            }

            return ($request->data()['domain'] ?? null) === 'b.example.com';
        });
    }

    public function test_sync_domains_ignores_primary_domain(): void
    {
        $this->actingAdmin();
        $this->fakePanel([]);

        $this->postJson(self::BASE . '/api/sites/9/domains', [
            'domains' => ['demo.example.com'],
        ])->assertOk()->assertJsonPath('code', 0);

        Http::assertNotSent(fn (Request $request) => str_contains($request->url(), '/host/v1/site/domain/add'));
    }

    public function test_sync_domains_rejects_invalid_domain(): void
    {
        $this->actingAdmin();
        $this->fakePanel([]);

        $this->postJson(self::BASE . '/api/sites/9/domains', [
            'domains' => ['http://bad.example.com'],
        ])->assertStatus(422);

        Http::assertNothingSent();
    }

    public function test_save_rewrite_posts_rule(): void
    {
        $this->actingAdmin();
        $this->fakePanel([]);

        $rule = 'location / { try_files $uri $uri/ /index.php?$query_string; }';

        $this->postJson(self::BASE . '/api/sites/9/rewrite', ['rule' => $rule])
            ->assertOk()
            ->assertJsonPath('code', 0);

        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/host/v1/site/rewrite')
            && $request->method() === 'POST'
            && $request['rule'] === $rule
            && (int) $request['siteid'] === 9);
    }

    public function test_save_ssl_requires_cert_and_key(): void
    {
        $this->actingAdmin();
        $this->fakePanel([]);

        $this->postJson(self::BASE . '/api/sites/9/ssl', ['cert' => 'CERT', 'key' => ''])
            ->assertOk()
            ->assertJsonPath('code', 40001);

        Http::assertNotSent(fn (Request $request) => str_contains($request->url(), '/host/v1/site/ssl')
            && $request->method() === 'POST');
    }

    public function test_save_ssl_posts_cert_and_key(): void
    {
        $this->actingAdmin();
        $this->fakePanel([]);

        $this->postJson(self::BASE . '/api/sites/9/ssl', ['cert' => 'CERT-BODY', 'key' => 'KEY-BODY'])
            ->assertOk()
            ->assertJsonPath('code', 0);

        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/host/v1/site/ssl')
            && $request->method() === 'POST'
            && $request['cert'] === 'CERT-BODY'
            && $request['key'] === 'KEY-BODY');
    }
}
