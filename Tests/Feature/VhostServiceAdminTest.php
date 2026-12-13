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
            ->assertSee('服务管理')
            // PHP 重启期间后台会短暂不可访问，页面必须能等服务恢复后自动刷新。
            ->assertSee('waitServiceBack', false);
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
            ->assertSee('loadConfig')
            ->assertSee('loadParams')
            ->assertSee('showPhpInfo')
            ->assertSee('loadBinlogs')
            ->assertSee('loadNginxStatus')
            ->assertSee('loadFpmStatus')
            ->assertSee('migrateDataDir')
            // 配置文件编辑器必须和行号列等高，不能再让 textarea 固定 432 而容器被行号撑开。
            ->assertSee('.cfg-wrap { display: flex; height: 432px;', false)
            ->assertSee('p.default', false);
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

    public function test_service_params_read_and_save(): void
    {
        $this->actingAdmin();
        Http::fake(function (Request $request) {
            if ($request->method() === 'POST') {
                return Http::response(['ok' => true, 'data' => [
                    'name' => 'nginx', 'file' => '/opt/cmspro/conf/nginx.conf',
                    'changed' => ['worker_processes'], 'backup' => 'nginx.conf.bak-1', 'reloaded' => true,
                ]]);
            }

            return Http::response(['ok' => true, 'data' => [
                'name' => 'nginx', 'file' => '/opt/cmspro/conf/nginx.conf',
                'items' => [
                    ['key' => 'worker_processes', 'label' => '工作进程数', 'group' => '性能', 'type' => 'number', 'value' => '2'],
                    ['key' => 'gzip', 'label' => 'Gzip 压缩', 'group' => '性能', 'type' => 'select', 'value' => 'on',
                        'options' => [['label' => '开启', 'value' => 'on'], ['label' => '关闭', 'value' => 'off']]],
                ],
            ]]);
        });

        $this->getJson(self::BASE . '/api/services/nginx/params')
            ->assertOk()
            ->assertJsonPath('data.items.0.key', 'worker_processes')
            ->assertJsonPath('data.items.1.value', 'on');

        $this->postJson(self::BASE . '/api/services/nginx/params', [
            'values' => ['worker_processes' => '4', 'gzip' => 'off'],
            'reload' => 1,
        ])->assertOk()
            ->assertJsonPath('data.changed.0', 'worker_processes')
            ->assertJsonPath('data.reloaded', true);

        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/host/v1/service/params')
            && $request->method() === 'POST'
            && $request['values']['worker_processes'] === '4'
            && $request['reload'] === true);
    }

    public function test_port_change_is_proxied_with_warning(): void
    {
        $this->actingAdmin();
        Http::fake(fn () => Http::response(['ok' => true, 'data' => [
            'name' => 'mysql', 'old' => 3306, 'port' => 3307,
            'warning' => '站点 .env 端口需自行更新',
        ]]));

        $res = $this->postJson(self::BASE . '/api/services/mysql/port', ['port' => 3307])
            ->assertOk()
            ->assertJsonPath('data.port', 3307);

        $this->assertStringContainsString('3307', (string) $res->json('message'));

        $this->postJson(self::BASE . '/api/services/nginx/port', ['port' => 8080])
            ->assertOk()
            ->assertJsonPath('code', 40001);

        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/host/v1/service/port')
            && (int) $request['port'] === 3307);
    }

    public function test_mysql_binlogs_purge_and_toggle(): void
    {
        $this->actingAdmin();
        Http::fake(fn () => Http::response(['ok' => true, 'data' => [
            'enabled' => true, 'total' => 2048, 'expire_seconds' => '2592000',
            'items' => [['name' => 'mysql-bin.000001', 'size' => 1024, 'current' => true]],
        ]]));

        $this->getJson(self::BASE . '/api/services/mysql/binlogs')
            ->assertOk()
            ->assertJsonPath('data.enabled', true)
            ->assertJsonPath('data.items.0.name', 'mysql-bin.000001');

        $this->postJson(self::BASE . '/api/services/mysql/binlogs/purge', [])->assertOk();
        $this->postJson(self::BASE . '/api/services/mysql/binlogs/toggle', ['enable' => 0])
            ->assertOk()
            ->assertJsonPath('code', 0);

        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/host/v1/mysql/binlogs/toggle')
            && $request['enable'] === false);
    }

    public function test_php_extensions_session_info_and_disable_functions(): void
    {
        $this->actingAdmin();
        Http::fake(function (Request $request) {
            $url = $request->url();
            if (str_contains($url, '/host/v1/php/extensions')) {
                return Http::response(['ok' => true, 'data' => [
                    'items' => [
                        ['name' => 'redis', 'loaded' => true, 'toggleable' => true, 'builtin' => false],
                        ['name' => 'core', 'loaded' => true, 'toggleable' => false, 'builtin' => true],
                    ],
                ]]);
            }
            if (str_contains($url, '/host/v1/php/session')) {
                return Http::response(['ok' => true, 'data' => [
                    'dir' => '/opt/cmspro/data/tmp/sessions', 'files' => 3, 'size' => 2048,
                    'maxlifetime' => '1440', 'exists' => true, 'removed' => 2, 'freed' => 1024,
                ]]);
            }
            if (str_contains($url, '/host/v1/php/info')) {
                return Http::response(['ok' => true, 'data' => ['text' => "phpinfo()\nPHP Version 8.3"]]);
            }
            if (str_contains($url, '/host/v1/php/disable-functions')) {
                return Http::response(['ok' => true, 'data' => ['list' => 'exec,shell_exec']]);
            }

            return Http::response(['ok' => true, 'data' => true]);
        });

        $this->getJson(self::BASE . '/api/services/php/extensions')
            ->assertOk()
            ->assertJsonPath('data.items.0.name', 'redis');

        $this->postJson(self::BASE . '/api/services/php/extensions', ['name' => 'redis', 'enable' => 0])
            ->assertOk();

        $this->getJson(self::BASE . '/api/services/php/session')
            ->assertOk()
            ->assertJsonPath('data.files', 3);

        $this->postJson(self::BASE . '/api/services/php/session/clear', ['max_age' => 0])
            ->assertOk()
            ->assertJsonPath('data.removed', 2);

        $this->getJson(self::BASE . '/api/services/php/info')
            ->assertOk()
            ->assertJsonPath('data.text', "phpinfo()\nPHP Version 8.3");

        $this->getJson(self::BASE . '/api/services/php/disable-functions')
            ->assertOk()
            ->assertJsonPath('data.list', 'exec,shell_exec');

        $this->postJson(self::BASE . '/api/services/php/disable-functions', ['list' => 'exec, system', 'reload' => 1])
            ->assertOk();

        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/host/v1/php/extensions')
            && $request->method() === 'POST'
            && $request['name'] === 'redis'
            && $request['enable'] === false);
    }

    public function test_nginx_status_fpm_status_and_datadir_migration(): void
    {
        $this->actingAdmin();
        Http::fake(function (Request $request) {
            $url = $request->url();
            if (str_contains($url, '/host/v1/nginx/status')) {
                return Http::response(['ok' => true, 'data' => [
                    'enabled' => true, 'port' => 18081,
                    'stats' => ['Active' => '3', 'accepts' => '10', 'requests' => '42'],
                ]]);
            }
            if (str_contains($url, '/host/v1/php/fpm-status')) {
                return Http::response(['ok' => true, 'data' => [
                    'supported' => true,
                    'pools' => [['key' => 'main', '进程池' => 'main', '活跃进程' => 2, '总进程' => 5]],
                ]]);
            }
            if (str_contains($url, '/host/v1/mysql/datadir')) {
                if ($request->method() === 'POST') {
                    return Http::response(['ok' => true, 'data' => [
                        'old' => '/opt/cmspro/data/mysql', 'path' => '/data/mysql',
                        'warning' => '旧目录仍保留',
                    ]]);
                }

                return Http::response(['ok' => true, 'data' => [
                    'path' => '/opt/cmspro/data/mysql', 'running' => true, 'os' => 'linux',
                ]]);
            }

            return Http::response(['ok' => true, 'data' => true]);
        });

        $this->getJson(self::BASE . '/api/services/nginx/nginx-status')
            ->assertOk()
            ->assertJsonPath('data.enabled', true)
            ->assertJsonPath('data.stats.Active', '3');

        $this->postJson(self::BASE . '/api/services/nginx/nginx-status', ['enable' => 0])
            ->assertOk()
            ->assertJsonPath('code', 0);

        $this->getJson(self::BASE . '/api/services/php/fpm-status')
            ->assertOk()
            ->assertJsonPath('data.pools.0.活跃进程', 2);

        $this->getJson(self::BASE . '/api/services/mysql/datadir')
            ->assertOk()
            ->assertJsonPath('data.path', '/opt/cmspro/data/mysql');

        $this->postJson(self::BASE . '/api/services/mysql/datadir', [
            'path' => '/data/mysql',
            'confirm' => 'MIGRATE',
        ])->assertOk()
            ->assertJsonPath('data.path', '/data/mysql');

        $this->postJson(self::BASE . '/api/services/mysql/datadir', ['path' => '/data/mysql'])
            ->assertStatus(422);

        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/host/v1/mysql/datadir')
            && $request->method() === 'POST'
            && $request['confirm'] === 'MIGRATE'
            && $request['path'] === '/data/mysql');
    }

    public function test_mysql_mem_guard_and_php_extension_install(): void
    {
        $this->actingAdmin();
        Http::fake(function (Request $request) {
            $url = $request->url();
            if (str_contains($url, '/host/v1/mysql/mem-guard')) {
                return Http::response(['ok' => true, 'data' => [
                    'enabled' => true, 'supported' => true,
                    'pids' => [1234], 'values' => ['1234' => '-1000'],
                    'note' => '已开启',
                ]]);
            }
            if (str_contains($url, '/host/v1/php/extensions/install')) {
                return Http::response(['ok' => true, 'data' => [
                    'name' => 'redis', 'file' => '/opt/cmspro/runtime/php/lib/php/extensions/redis.so',
                    'source' => 'redis.so', 'size' => 1024, 'loaded' => true,
                ]]);
            }

            return Http::response(['ok' => true, 'data' => true]);
        });

        $this->getJson(self::BASE . '/api/services/mysql/mem-guard')
            ->assertOk()
            ->assertJsonPath('data.enabled', true)
            ->assertJsonPath('data.values.1234', '-1000');

        $this->postJson(self::BASE . '/api/services/mysql/mem-guard', ['enable' => 1])
            ->assertOk()
            ->assertJsonPath('code', 0);

        $this->postJson(self::BASE . '/api/services/php/extensions/install', [
            'name' => 'redis',
            'url' => 'https://example.com/php_redis-6.3.0-8.3-nts-x64.zip',
        ])->assertOk()
            ->assertJsonPath('data.name', 'redis')
            ->assertJsonPath('data.loaded', true);

        $this->postJson(self::BASE . '/api/services/php/extensions/install', [
            'name' => '../evil',
            'url' => 'https://example.com/x.zip',
        ])->assertStatus(422);

        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/host/v1/php/extensions/install')
            && $request['name'] === 'redis'
            && str_contains((string) $request['url'], 'php_redis'));
    }

    public function test_clear_log_truncates_via_panel(): void
    {
        $this->actingAdmin();
        Http::fake(fn () => Http::response(['ok' => true, 'data' => [
            'file' => '/opt/cmspro/logs/nginx-error.log', 'freed' => 4096,
        ]]));

        $this->postJson(self::BASE . '/api/services/nginx/log/clear', ['type' => 'error'])
            ->assertOk()
            ->assertJsonPath('data.freed', 4096);

        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/host/v1/service/log/clear')
            && $request['type'] === 'error');
    }

    public function test_mysql_status_and_binlog_delete_proxy(): void
    {
        $this->actingAdmin();
        Http::fake(function (Request $request) {
            $url = $request->url();
            if (str_contains($url, '/host/v1/mysql/status')) {
                return Http::response(['ok' => true, 'data' => [
                    'uptime' => 3600, 'connections' => 12, 'bytes_sent' => 2048,
                    'bytes_received' => 1024, 'qps' => 1.5, 'tps' => 0.2,
                    'metrics' => [['field' => '索引命中率', 'current' => '99%', 'note' => '正常']],
                ]]);
            }
            if (str_contains($url, '/host/v1/mysql/binlogs/delete')) {
                return Http::response(['ok' => true, 'data' => ['name' => 'mysql-bin.000003']]);
            }

            return Http::response(['ok' => true, 'data' => true]);
        });

        $this->getJson(self::BASE . '/api/services/mysql/mysql-status')
            ->assertOk()
            ->assertJsonPath('data.uptime', 3600)
            ->assertJsonPath('data.qps', 1.5);

        // 仅 MySQL 支持
        $this->getJson(self::BASE . '/api/services/nginx/mysql-status')->assertStatus(404);

        $this->postJson(self::BASE . '/api/services/mysql/binlogs/delete', ['name' => 'mysql-bin.000003'])
            ->assertOk()
            ->assertJsonPath('code', 0);

        // 文件名必须安全
        $this->postJson(self::BASE . '/api/services/mysql/binlogs/delete', ['name' => '../etc/passwd'])
            ->assertStatus(422);
    }

    public function test_config_backups_and_restore_proxy(): void
    {
        $this->actingAdmin();
        Http::fake(function (Request $request) {
            $url = $request->url();
            if (str_contains($url, '/host/v1/service/config/backups')) {
                return Http::response(['ok' => true, 'data' => ['items' => [
                    ['name' => 'nginx.conf.bak-20261211100000', 'size' => 1024, 'mtime' => '2026-12-11 10:00:00'],
                ]]]);
            }
            if (str_contains($url, '/host/v1/service/config/restore')) {
                return Http::response(['ok' => true, 'data' => ['restored' => true, 'reloaded' => true]]);
            }

            return Http::response(['ok' => true, 'data' => true]);
        });

        $this->getJson(self::BASE . '/api/services/nginx/config/backups')
            ->assertOk()
            ->assertJsonPath('data.items.0.name', 'nginx.conf.bak-20261211100000');

        $this->postJson(self::BASE . '/api/services/nginx/config/restore', [
            'backup' => 'nginx.conf.bak-20261211100000',
            'reload' => 1,
        ])->assertOk()
            ->assertJsonPath('data.restored', true);

        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/host/v1/service/config/restore')
            && $request['name'] === 'nginx'
            && $request['backup'] === 'nginx.conf.bak-20261211100000'
            && $request['reload'] === true);
    }
}
