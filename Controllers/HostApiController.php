<?php

namespace App\Apps\CmsproVhost\Controllers;

use App\Apps\CmsproVhost\Services\VhostConnectionService;
use Illuminate\Http\Request;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * 虚拟主机对外转发接口：/api/cmspro/vhost/host/v1/*
 *
 * 部署形态：CmsproSaas 只有一台（中心），CmsproVhost 装在各节点服务器的 CMSPRO 中。
 * Saas 节点表单填本接口前缀，本控制器把请求原样转发到该节点本机的 CmsProPC
 * 控制面板（默认 http://127.0.0.1:9502/host/v1/*），从而绕开控制面板
 * 「仅监听 127.0.0.1」的跨机访问限制。
 *
 * 鉴权：X-Api-Key 原样透传，本应用不另设密钥、不做本地校验，由 CmsProPC
 * 面板裁决（与控制面板「设置」中的密钥天然一致）。
 *
 * 路径白名单：只放行 METHODS 中登记的面板接口，目标地址取应用配置
 * default_api_url，不接受外部传入地址，避免退化为任意地址的开放代理。
 */
class HostApiController
{
    /**
     * 面板路径 => 上游请求方法。
     * BOTH 表示读写复用同一路径（site/rewrite、site/ssl、site/config），
     * 沿用客户端请求方法，与 CmsProPC 的 GET/POST 双实现对应。
     */
    private const METHODS = [
        // ══ 系统 ══
        '/host/v1/ping' => 'POST',
        '/host/v1/php/versions' => 'GET',
        '/host/v1/php/config' => 'GET',
        '/host/v1/soft/installed' => 'GET',
        '/host/v1/php/cli-path' => 'GET',
        '/host/v1/sites-path' => 'GET',
        '/host/v1/service/status' => 'GET',
        '/host/v1/service/start' => 'POST',
        '/host/v1/service/admin' => 'POST',
        // 本地服务二进制更新（CmsProPC 1.1.0 起 Bin 归 root 独占，只能在面板侧替换）
        // POST 触发、GET 查进度：面板侧是异步任务，下载+重启耗时远超网关超时
        '/host/v1/service/update' => 'BOTH',
        '/host/v1/query-table' => 'GET',
        // ══ 站点 ══
        '/host/v1/site/add' => 'POST',
        '/host/v1/site/delete' => 'POST',
        '/host/v1/site/start' => 'POST',
        '/host/v1/site/stop' => 'POST',
        '/host/v1/site/stop-page' => 'POST',
        '/host/v1/site/info' => 'GET',
        '/host/v1/site/run-path' => 'POST',
        '/host/v1/site/php-version' => 'POST',
        '/host/v1/site/rewrite' => 'BOTH',
        '/host/v1/site/find' => 'GET',
        '/host/v1/site/list' => 'GET',
        '/host/v1/site/domains' => 'GET',
        '/host/v1/site/domain/add' => 'POST',
        '/host/v1/site/domain/delete' => 'POST',
        '/host/v1/site/ssl' => 'BOTH',
        '/host/v1/site/config' => 'BOTH',
        '/host/v1/site/dir-bindings' => 'GET',
        '/host/v1/site/dir-binding/add' => 'POST',
        '/host/v1/site/dir-binding/delete' => 'POST',
        '/host/v1/site/backup' => 'POST',
        '/host/v1/backup/latest' => 'GET',
        // ══ 数据库 ══
        '/host/v1/database/add' => 'POST',
        '/host/v1/database/find' => 'GET',
        '/host/v1/database/password' => 'POST',
        '/host/v1/database/delete' => 'POST',
        '/host/v1/database/backup' => 'POST',
        // ══ 文件 ══
        '/host/v1/files/create-dir' => 'POST',
        '/host/v1/files/delete-dir' => 'POST',
        '/host/v1/files/delete-file' => 'POST',
        '/host/v1/files/copy' => 'POST',
        '/host/v1/files/read' => 'GET',
        '/host/v1/files/save' => 'POST',
        '/host/v1/files/list' => 'GET',
        '/host/v1/files/upload' => 'POST',
        '/host/v1/files/download' => 'GET',
        '/host/v1/files/unzip' => 'POST',
        // ══ 计划任务 ══
        '/host/v1/crontab/add' => 'POST',
        '/host/v1/crontab/delete' => 'POST',
        '/host/v1/crontab/execute' => 'POST',
        '/host/v1/crontab/logs' => 'GET',
    ];

    /** 上传/下载走流式与 multipart，单独处理 */
    private const UPLOAD = '/host/v1/files/upload';

    private const DOWNLOAD = '/host/v1/files/download';

    /**
     * @param  Request  $request
     * @param  string  $path  路由捕获的面板路径（不含 /host/v1 前缀）
     */
    public function proxy(Request $request, $path)
    {
        $route = '/host/v1/' . trim((string) $path, '/');
        $upstream = self::METHODS[$route] ?? null;

        if ($upstream === null) {
            return response()->json([
                'ok' => false,
                'message' => '未开放的面板接口：' . $route,
            ], 404);
        }

        $config = VhostConnectionService::config();
        $base = rtrim((string) ($config['default_api_url'] ?? ''), '/');
        if ($base === '') {
            return response()->json([
                'ok' => false,
                'message' => '本节点未配置 CmsProPC 面板接口地址，请到「虚拟主机 → 应用设置」填写',
            ], 500);
        }

        $url = $base . $route;
        $apiKey = trim((string) $request->header('X-Api-Key', ''));

        // 转发不做重试：建站/建库等写操作重放会产生重复资源
        $client = Http::timeout((int) ($config['timeout'] ?? 30))
            ->withHeaders(array_filter([
                'X-Api-Key' => $apiKey,
                'Accept' => 'application/json',
            ]))
            ->withoutVerifying();

        try {
            if ($route === self::DOWNLOAD) {
                $response = $client->get($url, $request->query());

                return response($response->body(), $response->status())
                    ->header('Content-Type', $response->header('Content-Type') ?: 'application/octet-stream');
            }

            if ($route === self::UPLOAD) {
                $files = $request->allFiles();
                foreach ($files as $field => $file) {
                    $client = $client->attach(
                        $field,
                        fopen($file->getRealPath(), 'r'),
                        $file->getClientOriginalName()
                    );
                }

                return $this->passthrough(
                    $client->post($url, $request->except(array_keys($files)))
                );
            }

            $method = $upstream === 'BOTH' ? strtoupper((string) $request->method()) : $upstream;

            if ($method === 'POST') {
                $payload = $request->isJson() ? (array) $request->json()->all() : $request->all();
                $response = $client->asJson()->post($url, $payload);
            } else {
                $response = $client->get($url, $request->query());
            }

            return $this->passthrough($response);
        } catch (Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => '转发 CmsProPC 面板失败：' . $e->getMessage(),
            ], 502);
        }
    }

    /** 上游响应原样回吐：状态码、Content-Type 与 body 均不改写 */
    private function passthrough(Response $response)
    {
        return response($response->body(), $response->status())
            ->header('Content-Type', $response->header('Content-Type') ?: 'application/json');
    }
}
