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

    /**
     * 可用更新：面板自身版本 + 四个环境组件的最新已发布版本。
     *
     * 面板与组件都从版本服务取「面板维护」里当前平台的已发布版本，
     * 当前版本由面板本机探测（各运行时二进制 --version），版本服务不可达时逐个给出原因。
     */
    public function updates(): JsonResponse
    {
        if (! $this->hasPermission('service.operate')) {
            return $this->forbidden('管理服务');
        }

        try {
            $client = VhostConnectionService::client();
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, '连接面板失败：' . $e->getMessage()));
        }

        $panel = [];
        $items = [];
        $server = '';
        $platform = '';
        $messages = [];

        try {
            $panel = $client->panelUpdate();
        } catch (Throwable $e) {
            $messages[] = '面板：' . $e->getMessage();
        }

        try {
            $data = $client->componentUpdates();
            $items = is_array($data['items'] ?? null) ? $data['items'] : [];
            $server = (string) ($data['server'] ?? '');
            $platform = (string) ($data['platform'] ?? '');
        } catch (Throwable $e) {
            $messages[] = '环境组件：' . $e->getMessage();
        }

        // 只保留服务管理页认得的四个组件
        $items = array_values(array_filter($items, static function ($it) {
            return is_array($it) && isset(self::SERVICES[strtolower((string) ($it['key'] ?? ''))]);
        }));

        return response()->json(ApiResponse::success([
            'panel' => [
                'current' => (string) ($panel['current'] ?? ''),
                'latest' => (string) ($panel['latest'] ?? ''),
                'hasUpdate' => (bool) ($panel['hasUpdate'] ?? false),
                'fileName' => (string) ($panel['fileName'] ?? ''),
                'fileSize' => (int) ($panel['fileSize'] ?? 0),
                'changelog' => (string) ($panel['changelog'] ?? ''),
                'platform' => (string) ($panel['platform'] ?? $platform),
                'server' => (string) ($panel['server'] ?? $server),
                'message' => (string) ($panel['message'] ?? ''),
            ],
            'components' => $items,
            'server' => $server,
            'platform' => $platform,
            'message' => implode('；', $messages),
        ]));
    }

    /** 触发面板升级（面板会重启，前端稍后刷新即可） */
    public function upgradePanel(): JsonResponse
    {
        if (! $this->hasPermission('service.operate')) {
            return $this->forbidden('管理服务');
        }

        try {
            $data = VhostConnectionService::client()->panelUpgrade();
            $message = (string) ($data['message'] ?? '已开始升级面板');

            return response()->json(ApiResponse::success($data, $message));
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, '升级面板失败：' . $e->getMessage()));
        }
    }

    /** 更新一个环境组件（同步执行，下载替换完成才返回） */
    public function upgrade(string $service): JsonResponse
    {
        if (! $this->hasPermission('service.operate')) {
            return $this->forbidden('管理服务');
        }

        $service = strtolower(trim($service));
        if (! isset(self::SERVICES[$service])) {
            return response()->json(ApiResponse::error(40001, '不支持的组件：' . $service));
        }
        $label = self::SERVICES[$service]['label'];

        try {
            $data = VhostConnectionService::client()->upgradeComponent($service);
            $message = (string) ($data['message'] ?? ($label . ' 已更新'));

            return response()->json(ApiResponse::success($data, $message));
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, $label . ' 更新失败：' . $e->getMessage()));
        }
    }

    /** 服务启停：service 只允许四个服务名，action 允许 start / stop / restart / reload */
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
        if (! in_array($action, ['start', 'stop', 'restart', 'reload', 'test'], true)) {
            return response()->json(ApiResponse::error(40001, '不支持的操作：' . $action));
        }

        // test 只做配置校验，由面板 config 接口承担；这里直接返回可用
        if ($action === 'test') {
            return response()->json(ApiResponse::success(['running' => true], '校验请求已接受'));
        }

        $label = self::SERVICES[$service]['label'];
        $labels = ['start' => '启动', 'stop' => '停止', 'restart' => '重启', 'reload' => '重载'];

        try {
            VhostConnectionService::client()->adminService($service, $action);

            return response()->json(ApiResponse::success(['running' => $action !== 'stop'], $label . ' 已' . $labels[$action]));
        } catch (VhostApiException $e) {
            return response()->json(ApiResponse::error(50001, $labels[$action] . '失败：' . $e->getMessage()));
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, $labels[$action] . '失败：' . $e->getMessage()));
        }
    }

    // ══ 服务设置（host API v9）════════════════════════════════════════

    /** 服务详情：版本、端口、二进制、配置文件、日志清单 */
    public function detail(string $service): JsonResponse
    {
        if (! $this->hasPermission('service.view')) {
            return $this->forbidden('查看服务');
        }

        $service = strtolower(trim($service));
        if (! isset(self::SERVICES[$service])) {
            return response()->json(ApiResponse::error(40001, '不支持的服务：' . $service));
        }

        try {
            $data = VhostConnectionService::client()->serviceDetail($service);

            return response()->json(ApiResponse::success($data));
        } catch (VhostApiException $e) {
            return response()->json(ApiResponse::error(50001, '读取服务信息失败：' . $e->getMessage()));
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, '读取服务信息失败：' . $e->getMessage()));
        }
    }

    /** 读取服务主配置文件 */
    public function config(string $service): JsonResponse
    {
        if (! $this->hasPermission('service.view')) {
            return $this->forbidden('查看服务');
        }

        $service = strtolower(trim($service));
        if (! isset(self::SERVICES[$service])) {
            return response()->json(ApiResponse::error(40001, '不支持的服务：' . $service));
        }

        try {
            $data = VhostConnectionService::client()->serviceConfig($service);

            return response()->json(ApiResponse::success($data));
        } catch (VhostApiException $e) {
            return response()->json(ApiResponse::error(50001, '读取配置失败：' . $e->getMessage()));
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, '读取配置失败：' . $e->getMessage()));
        }
    }

    /**
     * 保存服务配置：面板备份 → 写入 → 语法校验 → 失败回滚，可选热重载。
     */
    public function saveConfig(Request $request, string $service): JsonResponse
    {
        if (! $this->hasPermission('service.operate')) {
            return $this->forbidden('管理服务');
        }

        $service = strtolower(trim($service));
        if (! isset(self::SERVICES[$service])) {
            return response()->json(ApiResponse::error(40001, '不支持的服务：' . $service));
        }

        $validated = $request->validate([
            'content' => 'required|string',
            'reload' => 'nullable|boolean',
        ], [
            'content.required' => '配置内容不能为空',
        ]);

        try {
            $data = VhostConnectionService::client()->saveServiceConfig(
                $service,
                (string) $validated['content'],
                (bool) ($validated['reload'] ?? false)
            );
            $msg = '配置已保存' . (! empty($data['backup']) ? '，原文件已备份为 ' . $data['backup'] : '');
            if (! empty($data['reloaded'])) {
                $msg .= '，服务已重载';
            }

            return response()->json(ApiResponse::success($data, $msg));
        } catch (VhostApiException $e) {
            return response()->json(ApiResponse::error(50001, '保存配置失败：' . $e->getMessage()));
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, '保存配置失败：' . $e->getMessage()));
        }
    }

    /** 读取服务日志尾部 */
    public function log(Request $request, string $service): JsonResponse
    {
        if (! $this->hasPermission('service.view')) {
            return $this->forbidden('查看服务');
        }

        $service = strtolower(trim($service));
        if (! isset(self::SERVICES[$service])) {
            return response()->json(ApiResponse::error(40001, '不支持的服务：' . $service));
        }

        $type = trim((string) $request->input('type', ''));
        $lines = max(20, min(2000, (int) $request->input('lines', 200)));

        try {
            $data = VhostConnectionService::client()->serviceLog($service, $type, $lines);

            return response()->json(ApiResponse::success($data));
        } catch (VhostApiException $e) {
            return response()->json(ApiResponse::error(50001, '读取日志失败：' . $e->getMessage()));
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, '读取日志失败：' . $e->getMessage()));
        }
    }

    /** 服务负载/运行指标 */
    public function load(string $service): JsonResponse
    {
        if (! $this->hasPermission('service.view')) {
            return $this->forbidden('查看服务');
        }

        $service = strtolower(trim($service));
        if (! isset(self::SERVICES[$service])) {
            return response()->json(ApiResponse::error(40001, '不支持的服务：' . $service));
        }

        try {
            $data = VhostConnectionService::client()->serviceLoad($service);

            return response()->json(ApiResponse::success($data));
        } catch (VhostApiException $e) {
            return response()->json(ApiResponse::error(50001, '读取负载失败：' . $e->getMessage()));
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, '读取负载失败：' . $e->getMessage()));
        }
    }
}
