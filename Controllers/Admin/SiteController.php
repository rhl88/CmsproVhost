<?php

namespace App\Apps\CmsproVhost\Controllers\Admin;

use App\Apps\CmsproVhost\Services\VhostApiException;
use App\Apps\CmsproVhost\Services\VhostConnectionService;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

/**
 * 后台 · 站点管理。
 *
 * 站点数据实时来自 CmsProPC 控制面板的 /host/v1/site/list，
 * 本应用不落库、不缓存，保证与本地驱动实际状态一致。
 */
class SiteController extends BaseController
{
    public function index()
    {
        if (! $this->hasPermission('site.view')) {
            abort(403, '无权查看站点');
        }

        // 新增站点弹窗的 PHP 版本预填值（应用设置中的「默认版本」）
        $preferredPhp = '83';
        try {
            $preferredPhp = (string) (VhostConnectionService::config()['preferred_php'] ?: '83');
        } catch (Throwable) {
            // 配置表尚未初始化时不阻断页面
        }

        return view('cmspro.vhost::Admin.sites.index', ['preferredPhp' => $preferredPhp]);
    }

    /**
     * 新增弹窗辅助数据：面板站点根目录与已装 PHP 版本。
     *
     * 面板暂时不可达时仍返回成功（附带 warning），前端降级为手动填写，
     * 避免网络抖动导致弹窗打不开。
     */
    public function meta(): JsonResponse
    {
        if (! $this->hasPermission('site.operate')) {
            return $this->forbidden('管理站点');
        }

        $config = ['preferred_php' => '83', 'site_root' => ''];
        try {
            $config = VhostConnectionService::config();
        } catch (Throwable) {
        }

        $data = [
            'php_versions' => [],
            'sites_path' => '',
            // 应用设置里的「网站路径」优先，留空时前端回落到面板站点根目录
            'site_root' => (string) ($config['site_root'] ?? ''),
            'preferred_php' => (string) (($config['preferred_php'] ?? '') ?: '83'),
        ];

        try {
            $client = VhostConnectionService::client();
            $data['php_versions'] = $client->phpVersions();
            $data['sites_path'] = (string) ($client->sitesPath() ?? '');

            return response()->json(ApiResponse::success($data));
        } catch (Throwable $e) {
            $data['warning'] = $e->getMessage();

            return response()->json(ApiResponse::success($data, '面板信息读取失败，可手动填写'));
        }
    }

    /** 新增站点 */
    public function store(Request $request): JsonResponse
    {
        if (! $this->hasPermission('site.operate')) {
            return $this->forbidden('管理站点');
        }

        $data = $request->validate([
            'domain' => ['required', 'string', 'max:255', 'regex:/^[A-Za-z0-9*._-]+$/'],
            'path' => ['required', 'string', 'max:255'],
            'php_version' => ['nullable', 'string', 'max:2'],
            'ps' => ['nullable', 'string', 'max:255'],
        ], [
            'domain.required' => '请填写域名',
            'domain.regex' => '域名只能包含字母、数字、点、连字符与 *',
            'path.required' => '请填写站点目录',
        ]);

        $domain = trim((string) $data['domain']);
        // 面板按 Windows 绝对路径处理，统一正斜杠并去掉尾部斜杠
        $path = rtrim(str_replace('\\', '/', trim((string) $data['path'])), '/');
        if (! preg_match('#^[A-Za-z]:/#', $path)) {
            return response()->json(ApiResponse::error(40001, '站点目录需为含盘符的绝对路径，如 D:/www/example.com'));
        }

        $phpVersion = trim((string) ($data['php_version'] ?? ''));
        if ($phpVersion !== '' && ! preg_match('/^\d{2}$/', $phpVersion)) {
            return response()->json(ApiResponse::error(40001, 'PHP 版本需为两位编码，如 83'));
        }
        if ($phpVersion === '') {
            try {
                $phpVersion = (string) (VhostConnectionService::config()['preferred_php'] ?: '83');
            } catch (Throwable) {
                $phpVersion = '83';
            }
        }

        try {
            $siteId = VhostConnectionService::client()->addSite(
                $domain,
                $path,
                $phpVersion,
                (string) ($data['ps'] ?? '')
            );

            return response()->json(ApiResponse::success(['siteId' => $siteId], '站点创建成功'));
        } catch (VhostApiException $e) {
            return response()->json(ApiResponse::error(50001, '站点创建失败：' . $e->getMessage()));
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, '站点创建失败：' . $e->getMessage()));
        }
    }

    /**
     * 修改站点。
     *
     * 面板不支持改主域名与站点根目录，可改 PHP 版本与运行目录（二选一或同时）。
     */
    public function update(Request $request, string $id): JsonResponse
    {
        if (! $this->hasPermission('site.operate')) {
            return $this->forbidden('管理站点');
        }

        $siteId = (int) $id;
        if ($siteId <= 0) {
            return response()->json(ApiResponse::error(40001, '站点 ID 无效'));
        }

        $data = $request->validate([
            'php_version' => ['nullable', 'string', 'max:2'],
            'run_path' => ['nullable', 'string', 'max:255'],
        ]);

        $phpVersion = trim((string) ($data['php_version'] ?? ''));
        $runPath = trim(str_replace('\\', '/', (string) ($data['run_path'] ?? '')));

        if ($phpVersion === '' && $runPath === '') {
            return response()->json(ApiResponse::error(40001, '没有需要修改的内容'));
        }
        if ($phpVersion !== '' && ! preg_match('/^\d{2}$/', $phpVersion)) {
            return response()->json(ApiResponse::error(40001, 'PHP 版本需为两位编码，如 83'));
        }
        if ($runPath !== '') {
            // 面板约定为相对站点根目录的路径，统一成 /xxx 形式
            $runPath = '/' . trim($runPath, '/');
        }

        try {
            $client = VhostConnectionService::client();
            if ($phpVersion !== '') {
                $client->setSitePhpVersion($siteId, $phpVersion);
            }
            if ($runPath !== '') {
                $client->setSiteRunPath($siteId, $runPath);
            }

            return response()->json(ApiResponse::success(null, '站点更新成功'));
        } catch (VhostApiException $e) {
            return response()->json(ApiResponse::error(50001, '站点更新失败：' . $e->getMessage()));
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, '站点更新失败：' . $e->getMessage()));
        }
    }

    /** 站点列表（Layui table 数据源格式） */
    public function list(Request $request): JsonResponse
    {
        if (! $this->hasPermission('site.view')) {
            return $this->forbidden('查看站点');
        }

        try {
            $sites = VhostConnectionService::client()->sites();
            $keyword = trim((string) $request->input('keyword', ''));
            if ($keyword !== '') {
                $sites = array_values(array_filter($sites, static function ($row) use ($keyword) {
                    return is_array($row) && str_contains((string) ($row['name'] ?? ''), $keyword);
                }));
            }

            // 与 Layui 统一分页参数（U48：page / per_page），避免前端每页条数设置失效
            $perPage = min(100, max(1, (int) $request->input('per_page', 20)));
            $page = max(1, (int) $request->input('page', 1));
            $total = count($sites);

            return response()->json([
                'code' => 0,
                'msg' => '',
                'count' => $total,
                'data' => array_values(array_slice($sites, ($page - 1) * $perPage, $perPage)),
            ]);
        } catch (VhostApiException $e) {
            return response()->json(ApiResponse::error(50001, $e->getMessage()));
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, '站点列表读取失败：' . $e->getMessage()));
        }
    }

    /** 启动站点 */
    public function start(Request $request, string $id): JsonResponse
    {
        return $this->operate($request, $id, 'start', '启动');
    }

    /** 停止站点 */
    public function stop(Request $request, string $id): JsonResponse
    {
        return $this->operate($request, $id, 'stop', '停止');
    }

    /** 删除站点 */
    public function destroy(Request $request, string $id): JsonResponse
    {
        return $this->operate($request, $id, 'delete', '删除');
    }

    /** 统一操作入口：站点 ID 由 URL 传入（字符串，方法内转 int，避免 TypeError） */
    private function operate(Request $request, string $id, string $action, string $label): JsonResponse
    {
        if (! $this->hasPermission('site.operate')) {
            return $this->forbidden('管理站点');
        }

        $siteId = (int) $id;
        if ($siteId <= 0) {
            return response()->json(ApiResponse::error(40001, '站点 ID 无效'));
        }
        $validated = $request->validate([
            'domain' => 'nullable|string|max:255',
        ]);
        $domain = (string) ($validated['domain'] ?? '');

        try {
            $client = VhostConnectionService::client();
            if ($action === 'start') {
                $client->startSite($siteId, $domain);
            } elseif ($action === 'stop') {
                $client->stopSite($siteId, $domain);
            } else {
                $client->deleteSite($siteId, $domain);
            }

            return response()->json(ApiResponse::success(null, $label . '成功'));
        } catch (VhostApiException $e) {
            return response()->json(ApiResponse::error(50001, $label . '失败：' . $e->getMessage()));
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, $label . '失败：' . $e->getMessage()));
        }
    }
}
