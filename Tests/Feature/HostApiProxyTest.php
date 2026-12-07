<?php

namespace App\Apps\CmsproVhost\Tests\Feature;

use App\Apps\CmsproVhost\Tests\VhostTestCase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

/**
 * 对外转发接口测试：/api/cmspro/vhost/host/v1/*
 *
 * 覆盖：GET/POST 方法映射与参数透传、X-Api-Key 原样转发、路径白名单、
 * 二进制下载透传、上游不可达时的 502 兜底。
 */
class HostApiProxyTest extends VhostTestCase
{
    private const BASE = '/api/cmspro/vhost/host/v1';

    public function test_get_request_is_proxied_with_query_and_key(): void
    {
        Http::fake([
            '127.0.0.1:9502/host/v1/site/list*' => Http::response(
                ['ok' => true, 'data' => [['id' => 1, 'name' => 'demo']]],
                200,
                ['Content-Type' => 'application/json']
            ),
        ]);

        $response = $this->withHeaders(['X-Api-Key' => 'node-key'])
            ->getJson(self::BASE . '/site/list?limit=20');

        $response->assertStatus(200)->assertJson(['ok' => true]);

        Http::assertSent(function (Request $request) {
            return $request->method() === 'GET'
                && $request->url() === 'http://127.0.0.1:9502/host/v1/site/list?limit=20'
                && $request->hasHeader('X-Api-Key', 'node-key');
        });
    }

    public function test_post_request_forwards_json_body(): void
    {
        Http::fake([
            '127.0.0.1:9502/host/v1/site/add*' => Http::response(
                ['ok' => true, 'data' => ['siteId' => 12]],
                200,
                ['Content-Type' => 'application/json']
            ),
        ]);

        $payload = ['domain' => 'a.example.com', 'path' => 'D:/www/a', 'php_version' => '83'];

        $response = $this->withHeaders(['X-Api-Key' => 'node-key'])
            ->postJson(self::BASE . '/site/add', $payload);

        $response->assertStatus(200)->assertJson(['data' => ['siteId' => 12]]);

        Http::assertSent(function (Request $request) use ($payload) {
            return $request->method() === 'POST'
                && str_ends_with($request->url(), '/host/v1/site/add')
                && $request['domain'] === $payload['domain']
                && $request['path'] === $payload['path']
                && $request->hasHeader('X-Api-Key', 'node-key');
        });
    }

    public function test_dual_method_path_follows_client_method(): void
    {
        Http::fake([
            '127.0.0.1:9502/host/v1/site/config*' => Http::response(
                ['ok' => true, 'data' => 'server {}'],
                200,
                ['Content-Type' => 'application/json']
            ),
        ]);

        $this->withHeaders(['X-Api-Key' => 'node-key'])
            ->getJson(self::BASE . '/site/config?siteid=1&domain=a.com')
            ->assertStatus(200);

        $this->withHeaders(['X-Api-Key' => 'node-key'])
            ->postJson(self::BASE . '/site/config', ['siteid' => 1, 'domain' => 'a.com', 'content' => 'x'])
            ->assertStatus(200);

        Http::assertSentCount(2);
        Http::assertSent(fn (Request $request) => $request->method() === 'GET');
        Http::assertSent(fn (Request $request) => $request->method() === 'POST');
    }

    public function test_api_key_is_passed_through_untouched(): void
    {
        // 本应用不校验密钥，把上游的 403 与文案原样回吐，由 CmsProPC 裁决
        Http::fake([
            '127.0.0.1:9502/host/v1/ping*' => Http::response(
                ['ok' => false, 'message' => 'API 密钥无效'],
                403,
                ['Content-Type' => 'application/json']
            ),
        ]);

        $this->postJson(self::BASE . '/ping', [])
            ->assertStatus(403)
            ->assertJson(['ok' => false, 'message' => 'API 密钥无效']);

        Http::assertSent(fn (Request $request) => ! $request->hasHeader('X-Api-Key'));
    }

    public function test_unknown_path_is_rejected_without_upstream_call(): void
    {
        Http::fake();

        $this->withHeaders(['X-Api-Key' => 'node-key'])
            ->getJson(self::BASE . '/not-exist')
            ->assertStatus(404)
            ->assertJson(['ok' => false]);

        Http::assertNothingSent();
    }

    public function test_binary_download_is_streamed_back(): void
    {
        Http::fake([
            '127.0.0.1:9502/host/v1/files/download*' => Http::response(
                'PK-BINARY',
                200,
                ['Content-Type' => 'application/zip']
            ),
        ]);

        $response = $this->withHeaders(['X-Api-Key' => 'node-key'])
            ->get(self::BASE . '/files/download?path=/www/a.zip');

        $response->assertStatus(200);
        $this->assertSame('PK-BINARY', $response->getContent());
        $this->assertStringContainsString('application/zip', (string) $response->headers->get('Content-Type'));
    }

    public function test_upstream_unreachable_returns_502(): void
    {
        Http::fake(function () {
            throw new ConnectionException('Connection refused');
        });

        $this->withHeaders(['X-Api-Key' => 'node-key'])
            ->getJson(self::BASE . '/site/list')
            ->assertStatus(502)
            ->assertJson(['ok' => false]);
    }
}
