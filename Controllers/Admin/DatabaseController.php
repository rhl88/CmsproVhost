<?php

namespace App\Apps\CmsproVhost\Controllers\Admin;

use App\Apps\CmsproVhost\Services\VhostApiException;
use App\Apps\CmsproVhost\Services\VhostConnectionService;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

/**
 * 后台 · 数据库管理。
 *
 * MySQL 走面板 `database/list`（含明文密码与所属站点），Redis 只做服务状态与启停，
 * 数据全部实时读面板，本应用不落库、不缓存。
 */
class DatabaseController extends BaseController
{
    /** 数据库管理页（MySQL / Redis 两个 tab） */
    public function index()
    {
        if (! $this->hasPermission('database.view')) {
            abort(403, '无权查看数据库');
        }

        return view('cmspro.vhost::Admin.databases.index');
    }

    /** MySQL 列表：库名 / 账号 / 密码 / 所属站点 / 端口 / 创建时间 */
    public function list(Request $request): JsonResponse
    {
        if (! $this->hasPermission('database.view')) {
            return $this->forbidden('查看数据库');
        }

        $keyword = trim((string) $request->input('keyword', ''));
        $page = max(1, (int) $request->input('page', 1));
        $perPage = (int) $request->input('per_page', 20);
        $perPage = $perPage > 0 && $perPage <= 200 ? $perPage : 20;
        $siteId = max(0, (int) $request->input('siteid', 0));

        try {
            $client = VhostConnectionService::client();
            $data = $client->databases($siteId, $keyword, $page, $perPage);
        } catch (VhostApiException $e) {
            return response()->json(ApiResponse::error(50001, '数据库列表读取失败：' . $e->getMessage()));
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, '数据库列表读取失败：' . $e->getMessage()));
        }

        // 站点 ID → 主域名，便于看出这个库属于哪个站点
        $siteNames = [];
        try {
            foreach ($client->sites() as $site) {
                $id = (int) ($site['id'] ?? 0);
                if ($id > 0) {
                    $siteNames[$id] = (string) ($site['name'] ?? '');
                }
            }
        } catch (Throwable) {
            // 站点列表失败不影响数据库列表返回
        }

        $items = [];
        foreach ($data['items'] as $row) {
            $row['siteid'] = (int) ($row['siteid'] ?? 0);
            $row['site_name'] = $siteNames[$row['siteid']] ?? '';
            $items[] = $row;
        }

        return response()->json(ApiResponse::success([
            'items' => $items,
            'total' => $data['total'],
            'page' => $page,
            'per_page' => $perPage,
        ]));
    }

    /**
     * 重设密码：不传 password 时由面板生成 16 位强密码，响应带回新密码。
     *
     * 可选 sync_env 同时把新密码写回站点根目录 .env 的 DB_PASSWORD。
     */
    public function resetPassword(Request $request, string $id): JsonResponse
    {
        if (! $this->hasPermission('database.operate')) {
            return $this->forbidden('管理数据库');
        }

        $recordId = (int) $id;
        if ($recordId <= 0) {
            return response()->json(ApiResponse::error(40001, '数据库记录 ID 无效'));
        }

        $validated = $request->validate([
            'password' => 'nullable|string|min:8|max:64',
            'sync_env' => 'nullable|boolean',
        ], [
            'password.min' => '密码至少 8 位',
            'password.max' => '密码最多 64 位',
        ]);

        $password = trim((string) ($validated['password'] ?? ''));
        $syncEnv = (bool) ($validated['sync_env'] ?? false);

        try {
            $client = VhostConnectionService::client();
            $data = $client->resetDatabasePassword($recordId, $password === '' ? null : $password, $syncEnv);
        } catch (VhostApiException $e) {
            return response()->json(ApiResponse::error(50001, '重设密码失败：' . $e->getMessage()));
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, '重设密码失败：' . $e->getMessage()));
        }

        if (empty($data['password'])) {
            return response()->json(ApiResponse::error(50001, '面板未返回新密码'));
        }

        return response()->json(ApiResponse::success([
            'database' => $data,
            'password_changed' => (bool) ($data['password_changed'] ?? true),
            'env_synced' => (bool) ($data['env_synced'] ?? false),
            'warning' => (string) ($data['warning'] ?? ''),
        ], '密码已重设'));
    }

    /** 备份数据库（面板导出 SQL 到自身备份目录） */
    public function backup(string $id): JsonResponse
    {
        if (! $this->hasPermission('database.operate')) {
            return $this->forbidden('管理数据库');
        }

        $recordId = (int) $id;
        if ($recordId <= 0) {
            return response()->json(ApiResponse::error(40001, '数据库记录 ID 无效'));
        }

        try {
            VhostConnectionService::client()->backupDatabase($recordId);

            return response()->json(ApiResponse::success(null, '备份成功'));
        } catch (VhostApiException $e) {
            return response()->json(ApiResponse::error(50001, '备份失败：' . $e->getMessage()));
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, '备份失败：' . $e->getMessage()));
        }
    }

    /** 删除数据库（面板会同时 DROP 库与账号，不可恢复） */
    public function destroy(string $id): JsonResponse
    {
        if (! $this->hasPermission('database.operate')) {
            return $this->forbidden('管理数据库');
        }

        $recordId = (int) $id;
        if ($recordId <= 0) {
            return response()->json(ApiResponse::error(40001, '数据库记录 ID 无效'));
        }

        try {
            VhostConnectionService::client()->deleteDatabase($recordId, 0, '', '');

            return response()->json(ApiResponse::success(null, '数据库已删除'));
        } catch (VhostApiException $e) {
            return response()->json(ApiResponse::error(50001, '删除失败：' . $e->getMessage()));
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, '删除失败：' . $e->getMessage()));
        }
    }

    /** Redis 运行状态（面板不可达时 running 为 null，前端显示「未知」） */
    public function redisStatus(): JsonResponse
    {
        if (! $this->hasPermission('database.view')) {
            return $this->forbidden('查看数据库');
        }

        try {
            $running = VhostConnectionService::client()->serviceStatus('redis');
        } catch (Throwable) {
            $running = null;
        }

        return response()->json(ApiResponse::success(['running' => $running]));
    }

    /** Redis 启停：action 只允许 start / stop / restart */
    public function redisAction(Request $request, string $action): JsonResponse
    {
        if (! $this->hasPermission('database.operate')) {
            return $this->forbidden('管理数据库');
        }

        $action = strtolower(trim($action));
        if (! in_array($action, ['start', 'stop', 'restart'], true)) {
            return response()->json(ApiResponse::error(40001, '不支持的操作'));
        }

        $labels = ['start' => '启动', 'stop' => '停止', 'restart' => '重启'];

        try {
            VhostConnectionService::client()->adminService('redis', $action);

            return response()->json(ApiResponse::success(null, 'Redis 已' . $labels[$action]));
        } catch (VhostApiException $e) {
            return response()->json(ApiResponse::error(50001, $labels[$action] . '失败：' . $e->getMessage()));
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, $labels[$action] . '失败：' . $e->getMessage()));
        }
    }
}
