<?php

namespace App\Apps\CmsproVhost\Controllers\Admin;

use App\Apps\CmsproVhost\Services\VhostApiException;
use App\Apps\CmsproVhost\Services\VhostConnectionService;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

/**
 * 后台 · 服务管理。
 *
 * 管理本机 CmsProPC 面板托管的基础服务：Nginx / PHP / MySQL / Redis。
 * 连接地址固定取「应用设置 → 连接设置」的面板地址，不另设配置。
 */
class ServiceController extends BaseController
{
    /** 允许控制的服务与展示名 */
    private const SERVICES = [
        'nginx' => ['label' => 'Nginx', 'desc' => '站点 Web 服务，停止后所有站点不可访问'],
        'php' => ['label' => 'PHP', 'desc' => 'PHP 运行环境（php-cgi / php-fpm）'],
        'mysql' => ['label' => 'MySQL', 'desc' => '站点数据库服务，停止后站点无法读写数据'],
        'redis' => ['label' => 'Redis', 'desc' => '缓存与队列服务，停止后相关功能不可用'],
    ];

    /** 服务管理页 */
    public function index()
    {
        if (! $this->hasPermission('service.view')) {
            abort(403, '无权查看服务');
        }

        return view('cmspro.vhost::Admin.services.index');
    }

    /** 面板信息 + 四个服务的运行状态 */
    public function status(): JsonResponse
    {
        if (! $this->hasPermission('service.view')) {
            return $this->forbidden('查看服务');
        }

        $config = VhostConnectionService::config();
        $online = false;
        $panel = [];
        $php = [];
        $message = '';
        $client = null;

        try {
            $client = VhostConnectionService::client();
            $panel = $client->ping();
            $online = ! empty($panel);
        } catch (VhostApiException $e) {
            $message = $e->getMessage();
        } catch (Throwable $e) {
            $message = $e->getMessage();
        }

        if ($client !== null && $online) {
            try {
                $php = $client->phpVersions();
            } catch (Throwable) {
                $php = [];
            }
        }

        $services = [];
        foreach (self::SERVICES as $key => $meta) {
            $running = null;
            if ($client !== null && $online) {
                try {
                    $running = $client->serviceStatus($key);
                } catch (Throwable) {
                    $running = null;
                }
            }
            $services[] = [
                'key' => $key,
                'label' => $meta['label'],
                'desc' => $meta['desc'],
                'running' => $running,
            ];
        }

        $os = strtolower((string) ($panel['os'] ?? ''));
        $notes = [];
        if ($os === 'windows') {
            $notes[] = 'Windows 面板中 Nginx 与 PHP 同属 web 守护组，操作 PHP 会连带重启 Nginx。';
        }
        $notes[] = 'Linux 面板若以 systemd 托管整套环境（非常驻服务模式），不支持单独启停单个服务，操作会返回面板提示。';

        return response()->json(ApiResponse::success([
            'online' => $online,
            'message' => $message,
            'api_url' => $config['default_api_url'],
            'panel' => [
                'panel' => (string) ($panel['panel'] ?? ''),
                'version' => (string) ($panel['version'] ?? ''),
                'api_version' => (int) ($panel['api_version'] ?? 0),
                'os' => $os,
                'root' => (string) ($panel['root'] ?? ''),
                'www' => (string) ($panel['www'] ?? ''),
            ],
            'php' => $php,
            'services' => $services,
            'notes' => $notes,
        ]));
    }

    /** 服务启停：service 只允许四个服务名，action 只允许 start / stop / restart */
    public function action(Request $request, string $service, string $action): JsonResponse
    {
        if (! $this->hasPermission('service.operate')) {
            return $this->forbidden('管理服务');
        }

        $service = strtolower(trim($service));
        if (! isset(self::SERVICES[$service])) {
            return response()->json(ApiResponse::error(40001, '不支持的服务：' . $service));
        }

        $action = strtolower(trim($action));
        if (! in_array($action, ['start', 'stop', 'restart'], true)) {
            return response()->json(ApiResponse::error(40001, '不支持的操作：' . $action));
        }

        $label = self::SERVICES[$service]['label'];
        $labels = ['start' => '启动', 'stop' => '停止', 'restart' => '重启'];

        try {
            VhostConnectionService::client()->adminService($service, $action);

            return response()->json(ApiResponse::success(['running' => $action !== 'stop'], $label . ' 已' . $labels[$action]));
        } catch (VhostApiException $e) {
            return response()->json(ApiResponse::error(50001, $labels[$action] . '失败：' . $e->getMessage()));
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, $labels[$action] . '失败：' . $e->getMessage()));
        }
    }
}
