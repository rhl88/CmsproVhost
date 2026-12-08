<?php

namespace App\Apps\CmsproVhost\Tests\Feature;

use App\Apps\CmsproVhost\Models\SiteDatabase;
use App\Apps\CmsproVhost\Tests\VhostTestCase;
use App\Models\ConfigItem;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

/**
 * 建站即建库：库名 / 账号 / 密码由本应用生成并留存，管理页与详情接口展示。
 */
class VhostSiteDatabaseTest extends VhostTestCase
{
    private const BASE = '/admin/cmspro/vhost';

    protected function setUp(): void
    {
        parent::setUp();

        $migration = require __DIR__ . '/../../Migrations/2026_12_08_000001_create_app_cmspro_vhost_site_databases_table.php';
        $migration->up();

        $this->seedAppConfigs();
        ConfigItem::where('code', 'app_cmspro_vhost_api_key')
            ->update(['value' => Crypt::encryptString('test-api-key')]);
    }

    private function site(): array
    {
        return [
            'id' => 9,
            'name' => 'demo.example.com',
            'path' => '/www/demo.example.com',
            'status' => 1,
            'php_version' => '83',
            'run_path' => '/',
            'ps' => '',
        ];
    }

    /** 面板桩：建站成功 + 建库成功 + 查库为空（库名可用）。 */
    private function fakePanel(bool $dbAddFails = false): void
    {
        Http::fake(function (Request $request) use ($dbAddFails) {
            $url = $request->url();

            if (str_contains($url, '/host/v1/site/add')) {
                return Http::response(['ok' => true, 'data' => [
                    'siteId' => 9, 'name' => 'demo.example.com', 'path' => '/www/demo.example.com',
                ]]);
            }
            if (str_contains($url, '/host/v1/site/list')) {
                return Http::response(['ok' => true, 'data' => [$this->site()]]);
            }
            if (str_contains($url, '/host/v1/database/find')) {
                return Http::response(['ok' => true, 'data' => []]);
            }
            if (str_contains($url, '/host/v1/database/add')) {
                if ($dbAddFails) {
                    return Http::response(['ok' => false, 'message' => '磁盘空间不足'], 500);
                }

                return Http::response(['ok' => true, 'data' => [
                    'id' => 3, 'name' => (string) $request['name'], 'user' => (string) $request['name'],
                ]]);
            }

            return Http::response(['ok' => true]);
        });
    }

    public function test_site_creation_creates_database_with_credentials(): void
    {
        $this->actingAdmin();
        $this->fakePanel();

        $res = $this->postJson(self::BASE . '/api/sites', [
            'domain' => 'demo.example.com',
            'path' => '/www/demo.example.com',
            'php_version' => '83',
        ])->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.warning', '');

        $db = $res->json('data.database');
        $this->assertIsArray($db);
        $this->assertStringStartsWith('vhost_', (string) $db['db_name']);
        $this->assertSame($db['db_name'], $db['db_user']);
        $this->assertSame(16, strlen((string) $db['db_password']));

        $row = SiteDatabase::query()->where('site_id', 9)->first();
        $this->assertNotNull($row);
        $this->assertSame((string) $db['db_name'], (string) $row->db_name);
        $this->assertSame((string) $db['db_password'], (string) $row->db_password);

        // 面板收到的是同一套库名与密码
        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/host/v1/database/add')
            && $request['name'] === $db['db_name']
            && $request['password'] === $db['db_password']);
    }

    public function test_database_failure_keeps_site_and_returns_warning(): void
    {
        $this->actingAdmin();
        $this->fakePanel(true);

        $res = $this->postJson(self::BASE . '/api/sites', [
            'domain' => 'demo.example.com',
            'path' => '/www/demo.example.com',
        ])->assertOk()->assertJsonPath('code', 0);

        $this->assertNotSame('', (string) $res->json('data.warning'));
        $this->assertNull($res->json('data.database'));
        $this->assertSame(0, SiteDatabase::query()->count());
    }

    public function test_manage_page_shows_database_credentials(): void
    {
        $this->actingAdmin();
        $this->fakePanel();
        SiteDatabase::query()->create([
            'site_id' => 9,
            'domain' => 'demo.example.com',
            'db_name' => 'vhost_abc123',
            'db_user' => 'vhost_abc123',
            'db_password' => 'p@ss-123456',
            'db_record_id' => 3,
        ]);

        $this->get(self::BASE . '/sites/manage?id=9')
            ->assertOk()
            ->assertSee('vhost_abc123')
            ->assertSee('数据库');
    }

    public function test_detail_returns_database(): void
    {
        $this->actingAdmin();
        $this->fakePanel();
        SiteDatabase::query()->create([
            'site_id' => 9,
            'domain' => 'demo.example.com',
            'db_name' => 'vhost_abc123',
            'db_user' => 'vhost_abc123',
            'db_password' => 'p@ss-123456',
            'db_record_id' => 3,
        ]);

        $this->getJson(self::BASE . '/api/sites/9/detail')
            ->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.database.db_name', 'vhost_abc123')
            ->assertJsonPath('data.database.db_password', 'p@ss-123456');
    }

    public function test_manual_database_creation_is_idempotent(): void
    {
        $this->actingAdmin();
        $this->fakePanel();

        $first = $this->postJson(self::BASE . '/api/sites/9/database')
            ->assertOk()->assertJsonPath('code', 0);
        $name = (string) $first->json('data.database.db_name');

        $second = $this->postJson(self::BASE . '/api/sites/9/database')
            ->assertOk()->assertJsonPath('code', 0);
        $this->assertSame($name, (string) $second->json('data.database.db_name'));

        $this->assertSame(1, SiteDatabase::query()->count());
        $this->assertSame(1, DB::table('app_cmspro_vhost_site_databases')->count());
    }
}
