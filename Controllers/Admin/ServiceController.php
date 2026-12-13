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

            $msg = $label . ' 已' . $labels[$action];
            if ($service === 'php' && in_array($action, ['restart', 'reload'], true)) {
                $msg = 'PHP 正在重启';
            }

            return response()->json(ApiResponse::success(['running' => $action !== 'stop'], $msg));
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
                $msg .= ($service === 'php' ? '，PHP 正在重启' : '，服务已重载');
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

    // ══ 参数与进阶运维（host API v10）══════════════════════════════════

    /** 服务参数表（含当前值） */
    public function params(string $service): JsonResponse
    {
        if (! $this->hasPermission('service.view')) {
            return $this->forbidden('查看服务');
        }
        $service = strtolower(trim($service));
        if (! isset(self::SERVICES[$service])) {
            return response()->json(ApiResponse::error(40001, '不支持的服务：' . $service));
        }

        try {
            return response()->json(ApiResponse::success(
                VhostConnectionService::client()->serviceParams($service)
            ));
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, '读取参数失败：' . $e->getMessage()));
        }
    }

    /** 保存服务参数 */
    public function saveParams(Request $request, string $service): JsonResponse
    {
        if (! $this->hasPermission('service.operate')) {
            return $this->forbidden('管理服务');
        }
        $service = strtolower(trim($service));
        if (! isset(self::SERVICES[$service])) {
            return response()->json(ApiResponse::error(40001, '不支持的服务：' . $service));
        }

        $validated = $request->validate([
            'values' => 'required|array',
            'values.*' => 'nullable|string|max:300',
            'reload' => 'nullable|boolean',
        ], [
            'values.required' => '没有提交任何参数',
        ]);

        try {
            $data = VhostConnectionService::client()->saveServiceParams(
                $service,
                array_map(static fn ($v) => (string) $v, (array) $validated['values']),
                (bool) ($validated['reload'] ?? false)
            );
            $changed = is_array($data['changed'] ?? null) ? $data['changed'] : [];
            $msg = $changed === [] ? '参数没有变化' : ('已更新 ' . count($changed) . ' 项参数');
            if (! empty($data['reloaded'])) {
                $msg .= ($service === 'php' ? '，PHP 正在重启' : '，服务已重载');
            }

            return response()->json(ApiResponse::success($data, $msg));
        } catch (VhostApiException $e) {
            return response()->json(ApiResponse::error(50001, '保存参数失败：' . $e->getMessage()));
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, '保存参数失败：' . $e->getMessage()));
        }
    }

    /** 修改 MySQL / Redis 端口 */
    public function port(Request $request, string $service): JsonResponse
    {
        if (! $this->hasPermission('service.operate')) {
            return $this->forbidden('管理服务');
        }
        $service = strtolower(trim($service));
        if (! in_array($service, ['mysql', 'redis'], true)) {
            return response()->json(ApiResponse::error(40001, '只支持修改 MySQL / Redis 的端口'));
        }

        $validated = $request->validate([
            'port' => 'required|integer|min:1|max:65535',
        ], [
            'port.required' => '请填写端口',
            'port.min' => '端口必须在 1~65535 之间',
            'port.max' => '端口必须在 1~65535 之间',
        ]);

        try {
            $data = VhostConnectionService::client()->changeServicePort($service, (int) $validated['port']);
            $msg = '端口已改为 ' . (int) $validated['port'] . '，服务已重启';
            if (! empty($data['warning'])) {
                $msg .= '；' . $data['warning'];
            }

            return response()->json(ApiResponse::success($data, $msg));
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, '修改端口失败：' . $e->getMessage()));
        }
    }

    /** 清空服务日志 */
    public function clearLog(Request $request, string $service): JsonResponse
    {
        if (! $this->hasPermission('service.operate')) {
            return $this->forbidden('管理服务');
        }
        $service = strtolower(trim($service));
        if (! isset(self::SERVICES[$service])) {
            return response()->json(ApiResponse::error(40001, '不支持的服务：' . $service));
        }

        try {
            $data = VhostConnectionService::client()->clearServiceLog(
                $service,
                trim((string) $request->input('type', ''))
            );
            $size = (int) ($data['freed'] ?? 0);

            return response()->json(ApiResponse::success($data, '日志已清空，释放 ' . $this->humanSize($size)));
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, '清空日志失败：' . $e->getMessage()));
        }
    }

    /** MySQL 二进制日志 */
    public function binlogs(string $service): JsonResponse
    {
        if (! $this->hasPermission('service.view')) {
            return $this->forbidden('查看服务');
        }
        if (strtolower(trim($service)) !== 'mysql') {
            return response()->json(ApiResponse::error(40001, '仅 MySQL 支持二进制日志'));
        }

        try {
            return response()->json(ApiResponse::success(
                VhostConnectionService::client()->mysqlBinlogs()
            ));
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, '读取二进制日志失败：' . $e->getMessage()));
        }
    }

    /** 清理二进制日志 */
    public function purgeBinlogs(string $service): JsonResponse
    {
        if (! $this->hasPermission('service.operate')) {
            return $this->forbidden('管理服务');
        }
        if (strtolower(trim($service)) !== 'mysql') {
            return response()->json(ApiResponse::error(40001, '仅 MySQL 支持二进制日志'));
        }

        try {
            $data = VhostConnectionService::client()->purgeMysqlBinlogs();

            return response()->json(ApiResponse::success($data, '已清理当前时间之前的二进制日志'));
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, '清理二进制日志失败：' . $e->getMessage()));
        }
    }

    /** 开关二进制日志 */
    public function toggleBinlog(Request $request, string $service): JsonResponse
    {
        if (! $this->hasPermission('service.operate')) {
            return $this->forbidden('管理服务');
        }
        if (strtolower(trim($service)) !== 'mysql') {
            return response()->json(ApiResponse::error(40001, '仅 MySQL 支持二进制日志'));
        }
        $enable = (bool) $request->input('enable', false);

        try {
            $data = VhostConnectionService::client()->toggleMysqlBinlog($enable);

            return response()->json(ApiResponse::success(
                $data,
                $enable ? '二进制日志已开启，MySQL 已重启' : '二进制日志已关闭，MySQL 已重启'
            ));
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, '切换二进制日志失败：' . $e->getMessage()));
        }
    }

    /** PHP 扩展列表 */
    public function extensions(string $service): JsonResponse
    {
        if (! $this->hasPermission('service.view')) {
            return $this->forbidden('查看服务');
        }
        if (strtolower(trim($service)) !== 'php') {
            return response()->json(ApiResponse::error(40001, '仅 PHP 支持扩展管理'));
        }

        try {
            return response()->json(ApiResponse::success(
                VhostConnectionService::client()->phpExtensions()
            ));
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, '读取扩展列表失败：' . $e->getMessage()));
        }
    }

    /** 启用/停用扩展 */
    public function toggleExtension(Request $request, string $service): JsonResponse
    {
        if (! $this->hasPermission('service.operate')) {
            return $this->forbidden('管理服务');
        }
        if (strtolower(trim($service)) !== 'php') {
            return response()->json(ApiResponse::error(40001, '仅 PHP 支持扩展管理'));
        }
        $validated = $request->validate([
            'name' => 'required|string|max:64',
            'enable' => 'required|boolean',
        ], [
            'name.required' => '缺少扩展名',
        ]);

        try {
            $data = VhostConnectionService::client()->togglePhpExtension(
                (string) $validated['name'],
                (bool) $validated['enable']
            );

            return response()->json(ApiResponse::success(
                $data,
                ($validated['enable'] ? '已启用扩展 ' : '已停用扩展 ') . $validated['name'] . '，PHP 正在重启'
            ));
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, '切换扩展失败：' . $e->getMessage()));
        }
    }

    /** PHP 会话统计 */
    public function session(string $service): JsonResponse
    {
        if (! $this->hasPermission('service.view')) {
            return $this->forbidden('查看服务');
        }
        if (strtolower(trim($service)) !== 'php') {
            return response()->json(ApiResponse::error(40001, '仅 PHP 支持会话管理'));
        }

        try {
            return response()->json(ApiResponse::success(
                VhostConnectionService::client()->phpSession()
            ));
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, '读取会话信息失败：' . $e->getMessage()));
        }
    }

    /** 清理过期会话 */
    public function clearSession(Request $request, string $service): JsonResponse
    {
        if (! $this->hasPermission('service.operate')) {
            return $this->forbidden('管理服务');
        }
        if (strtolower(trim($service)) !== 'php') {
            return response()->json(ApiResponse::error(40001, '仅 PHP 支持会话管理'));
        }
        $maxAge = max(0, (int) $request->input('max_age', 0));

        try {
            $data = VhostConnectionService::client()->clearPhpSession($maxAge);

            return response()->json(ApiResponse::success(
                $data,
                '已清理 ' . (int) ($data['removed'] ?? 0) . ' 个会话文件，释放 ' . $this->humanSize((int) ($data['freed'] ?? 0))
            ));
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, '清理会话失败：' . $e->getMessage()));
        }
    }

    /** phpinfo */
    public function phpInfo(string $service): JsonResponse
    {
        if (! $this->hasPermission('service.view')) {
            return $this->forbidden('查看服务');
        }
        if (strtolower(trim($service)) !== 'php') {
            return response()->json(ApiResponse::error(40001, '仅 PHP 支持 phpinfo'));
        }

        try {
            $text = VhostConnectionService::client()->phpInfo();

            return response()->json(ApiResponse::success(['text' => $text]));
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, '读取 phpinfo 失败：' . $e->getMessage()));
        }
    }

    /** 禁用函数当前值 */
    public function disableFunctions(string $service): JsonResponse
    {
        if (! $this->hasPermission('service.view')) {
            return $this->forbidden('查看服务');
        }
        if (strtolower(trim($service)) !== 'php') {
            return response()->json(ApiResponse::error(40001, '仅 PHP 支持禁用函数'));
        }

        try {
            return response()->json(ApiResponse::success([
                'list' => VhostConnectionService::client()->phpDisableFunctions(),
            ]));
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, '读取禁用函数失败：' . $e->getMessage()));
        }
    }

    /** 保存禁用函数 */
    public function saveDisableFunctions(Request $request, string $service): JsonResponse
    {
        if (! $this->hasPermission('service.operate')) {
            return $this->forbidden('管理服务');
        }
        if (strtolower(trim($service)) !== 'php') {
            return response()->json(ApiResponse::error(40001, '仅 PHP 支持禁用函数'));
        }
        $validated = $request->validate([
            'list' => 'nullable|string|max:5000',
            'reload' => 'nullable|boolean',
        ]);

        try {
            $data = VhostConnectionService::client()->savePhpDisableFunctions(
                (string) ($validated['list'] ?? ''),
                (bool) ($validated['reload'] ?? true)
            );

            return response()->json(ApiResponse::success($data, '禁用函数已保存，PHP 正在重启'));
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, '保存禁用函数失败：' . $e->getMessage()));
        }
    }

    /** Nginx 连接统计状态 */
    public function nginxStatus(string $service): JsonResponse
    {
        if (! $this->hasPermission('service.view')) {
            return $this->forbidden('查看服务状态');
        }
        if (strtolower(trim($service)) !== 'nginx') {
            return response()->json(ApiResponse::error(40001, '仅 Nginx 支持连接统计'));
        }

        try {
            return response()->json(ApiResponse::success(
                VhostConnectionService::client()->nginxStatus()
            ));
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, '读取连接统计失败：' . $e->getMessage()));
        }
    }

    /** 开启/关闭 Nginx 连接统计 */
    public function saveNginxStatus(Request $request, string $service): JsonResponse
    {
        if (! $this->hasPermission('service.operate')) {
            return $this->forbidden('管理服务');
        }
        if (strtolower(trim($service)) !== 'nginx') {
            return response()->json(ApiResponse::error(40001, '仅 Nginx 支持连接统计'));
        }
        $validated = $request->validate(['enable' => 'required|boolean']);

        try {
            $data = VhostConnectionService::client()->setNginxStatus((bool) $validated['enable']);

            return response()->json(ApiResponse::success(
                $data,
                ! empty($validated['enable']) ? '连接统计已开启' : '连接统计已关闭'
            ));
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, '设置连接统计失败：' . $e->getMessage()));
        }
    }

    /** PHP-FPM 状态（Linux 面板） */
    public function fpmStatus(string $service): JsonResponse
    {
        if (! $this->hasPermission('service.view')) {
            return $this->forbidden('查看服务状态');
        }
        if (strtolower(trim($service)) !== 'php') {
            return response()->json(ApiResponse::error(40001, '仅 PHP 支持 FPM 状态'));
        }

        try {
            return response()->json(ApiResponse::success(
                VhostConnectionService::client()->fpmStatus()
            ));
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, '读取 PHP-FPM 状态失败：' . $e->getMessage()));
        }
    }

    /** MySQL 当前数据目录 */
    public function dataDir(string $service): JsonResponse
    {
        if (! $this->hasPermission('service.view')) {
            return $this->forbidden('查看服务配置');
        }
        if (strtolower(trim($service)) !== 'mysql') {
            return response()->json(ApiResponse::error(40001, '仅 MySQL 支持数据目录迁移'));
        }

        try {
            return response()->json(ApiResponse::success(
                VhostConnectionService::client()->mysqlDataDir()
            ));
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, '读取数据目录失败：' . $e->getMessage()));
        }
    }

    /** 迁移 MySQL 数据目录（停服复制，耗时较长） */
    public function migrateDataDir(Request $request, string $service): JsonResponse
    {
        if (! $this->hasPermission('service.operate')) {
            return $this->forbidden('管理服务');
        }
        if (strtolower(trim($service)) !== 'mysql') {
            return response()->json(ApiResponse::error(40001, '仅 MySQL 支持数据目录迁移'));
        }
        $validated = $request->validate([
            'path' => 'required|string|max:500',
            'confirm' => 'required|string|in:MIGRATE',
        ]);

        @set_time_limit(0);
        ignore_user_abort(true);

        try {
            $data = VhostConnectionService::client()->migrateMysqlDataDir((string) $validated['path']);

            return response()->json(ApiResponse::success($data, '数据目录已迁移，旧目录仍保留'));
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, '迁移数据目录失败：' . $e->getMessage()));
        }
    }

    /** MySQL 内存保护状态 */
    public function memGuard(string $service): JsonResponse
    {
        if (! $this->hasPermission('service.view')) {
            return $this->forbidden('查看服务状态');
        }
        if (strtolower(trim($service)) !== 'mysql') {
            return response()->json(ApiResponse::error(40001, '仅 MySQL 支持内存保护'));
        }

        try {
            return response()->json(ApiResponse::success(
                VhostConnectionService::client()->mysqlMemGuard()
            ));
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, '读取内存保护状态失败：' . $e->getMessage()));
        }
    }

    /** 开启/关闭 MySQL 内存保护 */
    public function saveMemGuard(Request $request, string $service): JsonResponse
    {
        if (! $this->hasPermission('service.operate')) {
            return $this->forbidden('管理服务');
        }
        if (strtolower(trim($service)) !== 'mysql') {
            return response()->json(ApiResponse::error(40001, '仅 MySQL 支持内存保护'));
        }
        $validated = $request->validate(['enable' => 'required|boolean']);

        try {
            $data = VhostConnectionService::client()->setMysqlMemGuard((bool) $validated['enable']);

            return response()->json(ApiResponse::success(
                $data,
                ! empty($validated['enable']) ? '内存保护已开启' : '内存保护已关闭'
            ));
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, '设置内存保护失败：' . $e->getMessage()));
        }
    }

    /** MySQL 当前状态（启动时长/收发/QPS/TPS/binlog 位点 + 调优指标） */
    public function mysqlStatus(string $service): JsonResponse
    {
        if (! $this->hasPermission('service.view')) {
            return $this->forbidden('查看服务');
        }
        if (strtolower(trim($service)) !== 'mysql') {
            return response()->json(ApiResponse::error(40001, '仅 MySQL 支持状态指标'));
        }

        try {
            return response()->json(ApiResponse::success(
                VhostConnectionService::client()->mysqlStatus()
            ));
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, '读取状态失败：' . $e->getMessage()));
        }
    }

    /** 删除单个二进制日志（连同其之前的日志） */
    public function deleteBinlog(Request $request, string $service): JsonResponse
    {
        if (! $this->hasPermission('service.operate')) {
            return $this->forbidden('管理服务');
        }
        if (strtolower(trim($service)) !== 'mysql') {
            return response()->json(ApiResponse::error(40001, '仅 MySQL 支持二进制日志'));
        }
        $validated = $request->validate(['name' => ['required', 'string', 'regex:/^[A-Za-z0-9._-]+$/']]);

        try {
            $data = VhostConnectionService::client()->deleteMysqlBinlog((string) $validated['name']);

            return response()->json(ApiResponse::success($data, '已删除该日志及其之前的日志'));
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, '删除二进制日志失败：' . $e->getMessage()));
        }
    }

    /** 服务配置历史备份列表 */
    public function configBackups(string $service): JsonResponse
    {
        if (! $this->hasPermission('service.view')) {
            return $this->forbidden('查看服务');
        }

        try {
            return response()->json(ApiResponse::success(
                VhostConnectionService::client()->serviceConfigBackups(strtolower(trim($service)))
            ));
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, '读取历史备份失败：' . $e->getMessage()));
        }
    }

    /** 从历史备份恢复服务配置 */
    public function restoreConfig(Request $request, string $service): JsonResponse
    {
        if (! $this->hasPermission('service.operate')) {
            return $this->forbidden('管理服务');
        }
        $validated = $request->validate([
            'backup' => ['required', 'string', 'max:200'],
            'reload' => 'nullable|boolean',
        ]);

        try {
            $data = VhostConnectionService::client()->restoreServiceConfig(
                strtolower(trim($service)),
                (string) $validated['backup'],
                (bool) ($validated['reload'] ?? false)
            );

            return response()->json(ApiResponse::success($data, '已从历史备份恢复'));
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, '恢复备份失败：' . $e->getMessage()));
        }
    }

    /** 安装预编译 PHP 扩展包 */
    public function installExtension(Request $request, string $service): JsonResponse
    {
        if (! $this->hasPermission('service.operate')) {
            return $this->forbidden('管理服务');
        }
        if (strtolower(trim($service)) !== 'php') {
            return response()->json(ApiResponse::error(40001, '仅 PHP 支持扩展安装'));
        }
        $validated = $request->validate([
            'name' => ['required', 'string', 'regex:/^[a-z][a-z0-9_]{1,31}$/'],
            'url' => 'required|url|max:1000',
        ]);

        @set_time_limit(0);
        ignore_user_abort(true);

        try {
            $data = VhostConnectionService::client()->installPhpExtension(
                (string) $validated['name'],
                (string) $validated['url']
            );

            return response()->json(ApiResponse::success($data, '扩展已安装并启用'));
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, '安装扩展失败：' . $e->getMessage()));
        }
    }

    private function humanSize(int $bytes): string
    {
        if ($bytes >= 1073741824) {
            return round($bytes / 1073741824, 2) . ' GB';
        }
        if ($bytes >= 1048576) {
            return round($bytes / 1048576, 2) . ' MB';
        }
        if ($bytes >= 1024) {
            return round($bytes / 1024, 1) . ' KB';
        }

        return $bytes . ' B';
    }
}
