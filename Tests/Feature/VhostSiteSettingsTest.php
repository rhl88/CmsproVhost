<?php

namespace App\Apps\CmsproVhost\Tests\Feature;

use App\Apps\CmsproVhost\Services\RewriteTemplateService;
use App\Apps\CmsproVhost\Tests\VhostTestCase;
use App\Models\ConfigItem;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;

/**
 * 站点管理增强（面板 host API v8）：聚合设置、子目录绑定、配置文件、日志、SSL 与证书库、伪静态模板。
 */
class VhostSiteSettingsTest extends VhostTestCase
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

    /** @param array<string, mixed> $settings */
    private function fakePanel(array $settings = [], string $config = "server {\n    listen 80;\n}\n"): void
    {
        Http::fake(function (Request $request) use ($settings, $config) {
            $url = $request->url();

            if (str_contains($url, '/host/v1/site/list')) {
                return Http::response(['ok' => true, 'data' => [$this->site()]]);
            }
            if (str_contains($url, '/host/v1/site/domains')) {
                return Http::response(['ok' => true, 'data' => []]);
            }
            if (str_contains($url, '/host/v1/site/rewrite')) {
                return Http::response(['ok' => true, 'data' => 'try_files $uri $uri/ /index.php;']);
            }
            if (str_contains($url, '/host/v1/site/ssl')) {
                return Http::response(['ok' => true, 'data' => ['status' => false, 'key' => '', 'cert' => '']]);
            }
            if (str_contains($url, '/host/v1/site/settings')) {
                return Http::response(['ok' => true, 'data' => $settings]);
            }
            if (str_contains($url, '/host/v1/site/config')) {
                return Http::response(['ok' => true, 'data' => $config]);
            }

            return Http::response(['ok' => true]);
        });
    }

    public function test_detail_includes_settings_config_and_domain_ports(): void
    {
        $this->actingAdmin();
        $this->fakePanel([
            'path' => 'D:/www/demo.example.com',
            'runPath' => '/public',
            'domains' => [['domain' => 'demo.example.com', 'port' => 80], ['domain' => 'm.example.com', 'port' => 88]],
            'defaultDocs' => ['index.php', 'index.html'],
            'limit' => ['enabled' => true, 'conn' => 300, 'rateKb' => 512, 'timeout' => 120],
            'hotlink' => ['enabled' => false, 'exts' => ['jpg'], 'domains' => [], 'emptyRef' => true, 'return' => '404'],
            'forceHttps' => false,
            'bindings' => [['id' => 1, 'domain' => 'm.example.com', 'dir' => 'blog', 'port' => 88, 'rewrite' => '']],
        ]);

        $this->getJson(self::BASE . '/api/sites/9/detail')
            ->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.settings.runPath', '/public')
            ->assertJsonPath('data.settings.limit.conn', 300)
            ->assertJsonPath('data.settings.bindings.0.dir', 'blog')
            ->assertJsonPath('data.domainPorts.1.domain', 'm.example.com')
            ->assertJsonPath('data.domainPorts.1.port', 88)
            ->assertJsonPath('data.sslInfo', [])
            ->assertJsonPath('data.config', "server {\n    listen 80;\n}\n");
    }

    public function test_save_settings_sends_only_provided_keys(): void
    {
        $this->actingAdmin();
        $this->fakePanel();

        $this->postJson(self::BASE . '/api/sites/9/settings', [
            'limit' => ['enabled' => true, 'conn' => 300, 'rateKb' => 512, 'timeout' => 120],
        ])->assertOk()->assertJsonPath('code', 0);

        Http::assertSent(function (Request $request) {
            if (! str_contains($request->url(), '/host/v1/site/settings') || $request->method() !== 'POST') {
                return false;
            }
            $data = $request->data();

            return (int) ($data['siteid'] ?? 0) === 9
                && ($data['limit']['conn'] ?? null) === 300
                && ! array_key_exists('domains', $data)
                && ! array_key_exists('path', $data);
        });
    }

    public function test_save_settings_normalizes_domain_and_port(): void
    {
        $this->actingAdmin();
        $this->fakePanel();

        $this->postJson(self::BASE . '/api/sites/9/settings', [
            'domains' => [
                ['domain' => 'WWW.Example.com', 'port' => 8080],
                ['domain' => 'demo.example.com', 'port' => 80],
            ],
        ])->assertOk()->assertJsonPath('code', 0);

        Http::assertSent(function (Request $request) {
            if (! str_contains($request->url(), '/host/v1/site/settings') || $request->method() !== 'POST') {
                return false;
            }
            $domains = $request->data()['domains'] ?? [];

            return ($domains[0]['domain'] ?? '') === 'www.example.com'
                && (int) ($domains[0]['port'] ?? 0) === 8080;
        });
    }

    public function test_save_settings_rejects_invalid_port(): void
    {
        $this->actingAdmin();
        $this->fakePanel();

        $this->postJson(self::BASE . '/api/sites/9/settings', [
            'domains' => [['domain' => 'a.example.com', 'port' => 70000]],
        ])->assertStatus(422);

        Http::assertNotSent(fn (Request $request) => str_contains($request->url(), '/host/v1/site/settings')
            && $request->method() === 'POST');
    }

    public function test_dir_binding_add_update_delete(): void
    {
        $this->actingAdmin();
        $this->fakePanel();

        $this->postJson(self::BASE . '/api/sites/9/dir-bindings/update', [
            'op' => 'add', 'domain' => 'm.example.com', 'dir' => 'blog', 'port' => 88,
        ])->assertOk()->assertJsonPath('code', 0);

        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/host/v1/site/dir-binding/add')
            && $request['domain'] === 'm.example.com' && $request['dir'] === 'blog');

        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/host/v1/site/dir-binding/update')
            && (int) $request['port'] === 88);

        $this->postJson(self::BASE . '/api/sites/9/dir-bindings/update', [
            'op' => 'update', 'domain' => 'm.example.com', 'dir' => 'blog', 'port' => 88,
            'rewrite' => 'rewrite ^ /index.php last;',
        ])->assertOk()->assertJsonPath('code', 0);

        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/host/v1/site/dir-binding/update')
            && $request['rewrite'] === 'rewrite ^ /index.php last;');

        $this->postJson(self::BASE . '/api/sites/9/dir-bindings/update', [
            'op' => 'delete', 'domain' => 'm.example.com', 'dir' => 'blog',
        ])->assertOk()->assertJsonPath('code', 0);

        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/host/v1/site/dir-binding/delete'));
    }

    public function test_save_config_posts_content_and_surfaces_panel_error(): void
    {
        $this->actingAdmin();

        // 同一个 fake 里用开关切换面板行为：多次调用 Http::fake() 会叠加回调，
        // 后注册的回调不会覆盖先注册的，因此不能靠第二次 fake 模拟失败。
        $fail = false;
        Http::fake(function (Request $request) use (&$fail) {
            $url = $request->url();
            if (str_contains($url, '/host/v1/site/list')) {
                return Http::response(['ok' => true, 'data' => [$this->site()]]);
            }
            if (str_contains($url, '/host/v1/site/config') && $request->method() === 'POST') {
                return $fail
                    ? Http::response(['ok' => false, 'message' => 'nginx: [emerg] unknown directive "bad"'], 500)
                    : Http::response(['ok' => true, 'data' => '']);
            }

            return Http::response(['ok' => true]);
        });

        $content = "server {\n    listen 80;\n    server_name demo.example.com;\n}\n";

        $this->postJson(self::BASE . '/api/sites/9/config', ['content' => $content])
            ->assertOk()
            ->assertJsonPath('code', 0);

        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/host/v1/site/config')
            && $request->method() === 'POST'
            // Laravel 的 TrimStrings 中间件会去掉请求体首尾空白，末尾换行不会原样到达控制器
            && $request['content'] === rtrim($content)
            && $request['domain'] === 'demo.example.com');

        $fail = true;

        $res = $this->postJson(self::BASE . '/api/sites/9/config', ['content' => 'server { bad }'])
            ->assertOk()
            ->assertJsonPath('code', 50001);

        $this->assertStringContainsString('unknown directive', (string) $res->json('message'));
    }

    public function test_logs_filters_keyword_and_clamps_tail(): void
    {
        $this->actingAdmin();
        Http::fake(function (Request $request) {
            if (str_contains($request->url(), '/host/v1/site/list')) {
                return Http::response(['ok' => true, 'data' => [$this->site()]]);
            }
            if (str_contains($request->url(), '/host/v1/site/logs')) {
                return Http::response(['ok' => true, 'data' => [
                    'path' => 'D:/logs/demo.example.com.log',
                    'lines' => ['1.1.1.1 GET /a 200', '2.2.2.2 GET /b 404'],
                ]]);
            }

            return Http::response(['ok' => true]);
        });

        $res = $this->getJson(self::BASE . '/api/sites/9/logs?type=access&tail=99999&keyword=2.2.2.2')
            ->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.path', 'D:/logs/demo.example.com.log');

        $this->assertSame(['2.2.2.2 GET /b 404'], $res->json('data.lines'));

        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/host/v1/site/logs')
            && (int) $request['tail'] === 2000);
    }

    public function test_download_log_returns_attachment(): void
    {
        $this->actingAdmin();
        Http::fake(function (Request $request) {
            if (str_contains($request->url(), '/host/v1/site/list')) {
                return Http::response(['ok' => true, 'data' => [$this->site()]]);
            }

            return Http::response('log-body', 200, [
                'Content-Disposition' => 'attachment; filename="demo.example.com.access.log"',
                'Content-Type' => 'text/plain',
            ]);
        });

        $res = $this->get(self::BASE . '/api/sites/9/logs/download?type=access')
            ->assertOk();

        $this->assertStringContainsString('demo.example.com.access.log', (string) $res->headers->get('Content-Disposition'));
        $this->assertSame('log-body', $res->getContent());
    }

    public function test_disable_ssl_posts_to_panel(): void
    {
        $this->actingAdmin();
        $this->fakePanel();

        $this->postJson(self::BASE . '/api/sites/9/ssl/disable')
            ->assertOk()
            ->assertJsonPath('code', 0);

        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/host/v1/site/ssl/disable')
            && $request->method() === 'POST'
            && (int) $request['siteid'] === 9);
    }

    public function test_cert_library_list_save_deploy_delete(): void
    {
        $this->actingAdmin();
        Http::fake(function (Request $request) {
            $url = $request->url();
            if (str_contains($url, '/host/v1/site/list')) {
                return Http::response(['ok' => true, 'data' => [$this->site()]]);
            }
            if (str_contains($url, '/host/v1/certs')) {
                return Http::response(['ok' => true, 'data' => [
                    ['id' => 5, 'name' => 'demo', 'domains' => ['demo.example.com'], 'brand' => '手动', 'notAfter' => '2027-01-11'],
                ]]);
            }
            if (str_contains($url, '/host/v1/cert/save')) {
                return Http::response(['ok' => true, 'data' => ['id' => 6, 'name' => 'demo']]);
            }

            return Http::response(['ok' => true]);
        });

        $this->getJson(self::BASE . '/api/certs')
            ->assertOk()
            ->assertJsonPath('data.items.0.id', 5)
            ->assertJsonPath('data.items.0.notAfter', '2027-01-11');

        $this->postJson(self::BASE . '/api/certs', [
            'name' => 'demo', 'brand' => '手动', 'cert' => 'CERT', 'key' => 'KEY',
        ])->assertOk()->assertJsonPath('code', 0);

        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/host/v1/cert/save')
            && $request['cert'] === 'CERT');

        $this->postJson(self::BASE . '/api/certs/5/deploy', ['siteid' => 9])
            ->assertOk()
            ->assertJsonPath('code', 0);

        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/host/v1/site/cert/deploy')
            && (int) $request['siteid'] === 9 && (int) $request['certid'] === 5);

        $this->postJson(self::BASE . '/api/certs/5/delete')
            ->assertOk()
            ->assertJsonPath('code', 0);

        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/host/v1/cert/delete')
            && (int) $request['id'] === 5);
    }

    public function test_rewrite_templates_list_save_and_delete_guard(): void
    {
        $this->actingAdmin();

        // 「无伪静态」（空片段）排第一，作为默认推荐项；随后是 Laravel/CmsPro 等内置模板
        $this->getJson(self::BASE . '/api/rewrite-templates')
            ->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.items.0.name', 'none')
            ->assertJsonPath('data.items.0.content', '')
            ->assertJsonPath('data.items.0.custom', false)
            ->assertJsonPath('data.items.1.name', 'laravel')
            ->assertJsonPath('data.items.1.custom', false);

        $name = 'ut_' . uniqid();

        try {
            $this->postJson(self::BASE . '/api/rewrite-templates', [
                'name' => $name,
                'content' => "location / {\n    try_files \$uri \$uri/ /index.php?\$query_string;\n}\n",
            ])->assertOk()->assertJsonPath('code', 0);

            $this->assertContains($name, array_column(RewriteTemplateService::custom(), 'name'));

            $this->postJson(self::BASE . '/api/rewrite-templates/delete', ['name' => $name])
                ->assertOk()
                ->assertJsonPath('code', 0);

            $this->assertNotContains($name, array_column(RewriteTemplateService::custom(), 'name'));
        } finally {
            RewriteTemplateService::delete($name);
        }

        // 内置模板不可删除
        $this->postJson(self::BASE . '/api/rewrite-templates/delete', ['name' => 'laravel'])
            ->assertOk()
            ->assertJsonPath('code', 40401);

        // 模板里出现块级指令时提前拒绝，避免存进注定无法应用的模板
        $this->postJson(self::BASE . '/api/rewrite-templates', [
            'name' => 'bad_' . uniqid(),
            'content' => "server {\n    listen 80;\n}\n",
        ])->assertOk()->assertJsonPath('code', 40001);
    }
}
