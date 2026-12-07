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

        return view('cmspro.vhost::Admin.sites.index');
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
