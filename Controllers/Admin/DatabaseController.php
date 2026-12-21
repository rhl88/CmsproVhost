<?php

namespace App\Apps\CmsproVhost\Controllers\Admin;

use App\Apps\CmsproVhost\Services\VhostApiException;
use App\Apps\CmsproVhost\Services\VhostConnectionService;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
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

        @set_time_limit(0);
        ignore_user_abort(true);

        try {
            $data = VhostConnectionService::client()->backupDatabase($recordId);

            return response()->json(ApiResponse::success([
                'backup' => $data,
            ], '备份成功' . (! empty($data['name']) ? '：' . $data['name'] : '')));
        } catch (VhostApiException $e) {
            return response()->json(ApiResponse::error(50001, '备份失败：' . $e->getMessage()));
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, '备份失败：' . $e->getMessage()));
        }
    }

    /** 备份列表：id 为数据库记录 ID，0 表示全部数据库备份 */
    public function backups(string $id): JsonResponse
    {
        if (! $this->hasPermission('database.view')) {
            return $this->forbidden('查看数据库');
        }

        try {
            $data = VhostConnectionService::client()->databaseBackups(max(0, (int) $id));

            return response()->json(ApiResponse::success($data));
        } catch (VhostApiException $e) {
            return response()->json(ApiResponse::error(50001, '读取备份列表失败：' . $e->getMessage()));
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, '读取备份列表失败：' . $e->getMessage()));
        }
    }

    /** 下载备份文件（由面板流式返回，本应用只做转发） */
    public function downloadBackup(string $backup)
    {
        if (! $this->hasPermission('database.view')) {
            return $this->forbidden('查看数据库');
        }

        $backupId = (int) $backup;
        if ($backupId <= 0) {
            return response()->json(ApiResponse::error(40001, '备份 ID 无效'));
        }

        @set_time_limit(0);

        try {
            $file = VhostConnectionService::client()->downloadDatabaseBackup($backupId);
        } catch (VhostApiException $e) {
            return response()->json(ApiResponse::error(50001, '下载备份失败：' . $e->getMessage()));
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, '下载备份失败：' . $e->getMessage()));
        }

        $filename = (string) ($file['filename'] ?? '');
        if ($filename === '' || $filename === 'download') {
            $filename = 'db-backup-' . $backupId . '.sql';
        }
        $filename = basename(str_replace(['\\', '"'], ['/', ''], $filename));
        $filename = preg_replace('/[^A-Za-z0-9._-]+/', '_', $filename) ?: ('db-backup-' . $backupId . '.sql');

        return response($file['body'] ?? '', 200, [
            'Content-Type' => 'application/octet-stream',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Content-Length' => (string) strlen((string) ($file['body'] ?? '')),
            'Cache-Control' => 'no-store',
        ]);
    }

    /** 删除备份（文件 + 记录） */
    public function deleteBackup(string $backup): JsonResponse
    {
        if (! $this->hasPermission('database.operate')) {
            return $this->forbidden('管理数据库');
        }

        $backupId = (int) $backup;
        if ($backupId <= 0) {
            return response()->json(ApiResponse::error(40001, '备份 ID 无效'));
        }

        try {
            VhostConnectionService::client()->deleteDatabaseBackup($backupId);

            return response()->json(ApiResponse::success(null, '备份已删除'));
        } catch (VhostApiException $e) {
            return response()->json(ApiResponse::error(50001, '删除备份失败：' . $e->getMessage()));
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, '删除备份失败：' . $e->getMessage()));
        }
    }

    /**
     * 用备份恢复数据库。
     *
     * 恢复会覆盖现有表数据，前端必须二次确认；auto_backup=1 时先对同库再打一份备份。
     */
    public function restoreBackup(Request $request, string $backup): JsonResponse
    {
        if (! $this->hasPermission('database.operate')) {
            return $this->forbidden('管理数据库');
        }

        $backupId = (int) $backup;
        if ($backupId <= 0) {
            return response()->json(ApiResponse::error(40001, '备份 ID 无效'));
        }

        $dbId = max(0, (int) $request->input('databaseid', 0));
        $autoBackup = (bool) $request->input('auto_backup', true);
        $auto = null;

        @set_time_limit(0);
        ignore_user_abort(true);

        try {
            $client = VhostConnectionService::client();

            if ($autoBackup && $dbId > 0) {
                try {
                    $auto = $client->backupDatabase($dbId);
                } catch (Throwable $e) {
                    return response()->json(ApiResponse::error(50001, '恢复前的自动备份失败，已中止：' . $e->getMessage()));
                }
            }

            $data = $client->restoreDatabaseBackup($backupId);

            return response()->json(ApiResponse::success([
                'restore' => $data,
                'auto_backup' => $auto,
            ], '数据库已恢复'));
        } catch (VhostApiException $e) {
            return response()->json(ApiResponse::error(50001, '恢复失败：' . $e->getMessage()));
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, '恢复失败：' . $e->getMessage()));
        }
    }

    /** 上传 SQL 文件并导入到指定数据库 */
    public function importSql(Request $request, string $id): JsonResponse
    {
        if (! $this->hasPermission('database.operate')) {
            return $this->forbidden('管理数据库');
        }

        $recordId = (int) $id;
        if ($recordId <= 0) {
            return response()->json(ApiResponse::error(40001, '数据库记录 ID 无效'));
        }

        $request->validate([
            'sql' => 'required|file|max:102400',
            'auto_backup' => 'nullable|boolean',
        ], [
            'sql.required' => '请选择要导入的 SQL 文件',
            'sql.file' => '上传内容不是有效文件',
            'sql.max' => 'SQL 文件不能超过 100MB',
        ]);

        $file = $request->file('sql');
        if ($file === null || ! $file->isValid()) {
            return response()->json(ApiResponse::error(40001, '文件上传失败，请重试'));
        }
        $ext = strtolower((string) $file->getClientOriginalExtension());
        if ($ext !== 'sql') {
            return response()->json(ApiResponse::error(40001, '只允许导入 .sql 文件'));
        }

        $auto = null;

        @set_time_limit(0);
        ignore_user_abort(true);

        try {
            $client = VhostConnectionService::client();

            if ((bool) $request->input('auto_backup', true)) {
                try {
                    $auto = $client->backupDatabase($recordId);
                } catch (Throwable $e) {
                    return response()->json(ApiResponse::error(50001, '导入前的自动备份失败，已中止：' . $e->getMessage()));
                }
            }

            $data = $client->importDatabase($recordId, (string) $file->getRealPath());

            return response()->json(ApiResponse::success([
                'import' => $data,
                'auto_backup' => $auto,
            ], 'SQL 已导入'));
        } catch (VhostApiException $e) {
            return response()->json(ApiResponse::error(50001, '导入失败：' . $e->getMessage()));
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, '导入失败：' . $e->getMessage()));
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

    /**
     * 新建数据库：库名留空时自动生成 vhost_xxxxxx，账号默认同库名，密码留空时随机 16 位。
     *
     * 可选 siteid 建立「站点 → 数据库」关联，面板会校验站点是否存在。
     */
    public function store(Request $request): JsonResponse
    {
        if (! $this->hasPermission('database.operate')) {
            return $this->forbidden('管理数据库');
        }

        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:64', 'regex:/^[A-Za-z0-9_]*$/'],
            'user' => ['nullable', 'string', 'max:64', 'regex:/^[A-Za-z0-9_]*$/'],
            'password' => 'nullable|string|min:8|max:64',
            'siteid' => 'nullable|integer|min:0',
            'ps' => 'nullable|string|max:120',
        ], [
            'name.regex' => '库名只能包含字母、数字与下划线',
            'user.regex' => '账号只能包含字母、数字与下划线',
            'password.min' => '密码至少 8 位',
            'password.max' => '密码最多 64 位',
        ]);

        $name = trim((string) ($validated['name'] ?? ''));
        if ($name === '') {
            $name = 'vhost_' . strtolower(Str::random(6));
        }
        $user = trim((string) ($validated['user'] ?? ''));
        if ($user === '') {
            $user = $name;
        }
        $password = trim((string) ($validated['password'] ?? ''));
        if ($password === '') {
            $password = Str::random(16);
        }
        $siteId = max(0, (int) ($validated['siteid'] ?? 0));
        $ps = trim((string) ($validated['ps'] ?? ''));

        try {
            $client = VhostConnectionService::client();

            // 库名已被占用时换一个随机名再试，避免直接失败
            for ($i = 0; $i < 3; $i++) {
                try {
                    if ($client->findDatabase($name) === null) {
                        break;
                    }
                } catch (Throwable) {
                    break;
                }
                $name = 'vhost_' . strtolower(Str::random(6));
            }

            $row = $client->createDatabase($name, $user, $password, $siteId, $ps);
            if ($row === []) {
                $row = ['name' => $name, 'username' => $user, 'password' => $password, 'siteid' => $siteId, 'ps' => $ps];
            }
        } catch (VhostApiException $e) {
            return response()->json(ApiResponse::error(50001, '创建数据库失败：' . $e->getMessage()));
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, '创建数据库失败：' . $e->getMessage()));
        }

        return response()->json(ApiResponse::success(['database' => $row], '数据库已创建'));
    }

    /**
     * MySQL root 账号信息。
     *
     * 面板 host API 未开放该能力时返回 available=false，前端给出说明而不是报错。
     */
    public function rootAccount(): JsonResponse
    {
        if (! $this->hasPermission('database.view')) {
            return $this->forbidden('查看数据库');
        }

        try {
            $row = VhostConnectionService::client()->databaseRoot();
        } catch (VhostApiException $e) {
            return response()->json(ApiResponse::success([
                'available' => false,
                'message' => $e->getMessage(),
            ], '面板暂未开放 root 账号接口'));
        } catch (Throwable $e) {
            return response()->json(ApiResponse::success([
                'available' => false,
                'message' => $e->getMessage(),
            ], '面板暂未开放 root 账号接口'));
        }

        if ($row === []) {
            return response()->json(ApiResponse::success([
                'available' => false,
                'message' => '面板未返回 root 账号信息',
            ]));
        }

        return response()->json(ApiResponse::success([
            'available' => true,
            'account' => $row,
        ]));
    }

    /** 重设 MySQL root 密码（面板同步 .env 与自身配置，新密码只回一次） */
    public function resetRootPassword(Request $request): JsonResponse
    {
        if (! $this->hasPermission('database.operate')) {
            return $this->forbidden('管理数据库');
        }

        $validated = $request->validate([
            'mode' => 'nullable|in:generate,manual',
            'password' => 'nullable|string|min:8|max:64',
            'sync_env' => 'nullable|boolean',
        ], [
            'password.min' => '密码至少 8 位',
            'password.max' => '密码最多 64 位',
        ]);

        $mode = (string) ($validated['mode'] ?? 'generate');
        $password = trim((string) ($validated['password'] ?? ''));
        if ($mode === 'manual' && $password === '') {
            return response()->json(ApiResponse::error(40001, '请填写新密码'));
        }
        if ($password === '') {
            $password = Str::random(16);
        }
        $syncEnv = (bool) ($validated['sync_env'] ?? true);

        try {
            $envelope = VhostConnectionService::client()->resetDatabaseRootPassword($password, $syncEnv);
        } catch (VhostApiException $e) {
            return response()->json(ApiResponse::error(50001, '重设 root 密码失败：' . $e->getMessage()));
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, '重设 root 密码失败：' . $e->getMessage()));
        }

        return response()->json(ApiResponse::success([
            'password' => $password,
            'env_synced' => (bool) ($envelope['env_synced'] ?? false),
            'warning' => (string) ($envelope['warning'] ?? ''),
        ], 'root 密码已重设'));
    }

    /** Redis 运行时信息（版本/内存/连接/键空间）；面板未开放时 available=false */
    public function redisInfo(): JsonResponse
    {
        if (! $this->hasPermission('database.view')) {
            return $this->forbidden('查看数据库');
        }

        try {
            $info = VhostConnectionService::client()->redisInfo();
        } catch (VhostApiException $e) {
            return response()->json(ApiResponse::success([
                'available' => false,
                'message' => $e->getMessage(),
            ], '面板暂未开放 Redis 信息接口'));
        } catch (Throwable $e) {
            return response()->json(ApiResponse::success([
                'available' => false,
                'message' => $e->getMessage(),
            ], '面板暂未开放 Redis 信息接口'));
        }

        return response()->json(ApiResponse::success([
            'available' => $info !== [],
            'info' => $info,
        ]));
    }

    /** Redis 运行状态（面板不可达时 running 为 null，前端显示「未知」） */
    public function redisStatus(): JsonResponse    {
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

    /** Redis 键列表（面板未实现 redis/keys 时返回 50001，前端降级提示） */
    public function redisKeys(Request $request): JsonResponse
    {
        if (! $this->hasPermission('database.view')) {
            return $this->forbidden('查看数据库');
        }

        $db = (int) $request->input('db', 0);
        if ($db < 0 || $db > 15) {
            return response()->json(ApiResponse::error(40001, '数据库编号必须在 0-15 之间'));
        }
        $keyword = trim((string) $request->input('keyword', ''));
        $page = max(1, (int) $request->input('page', 1));
        $perPage = min(100, max(1, (int) $request->input('per_page', 20)));

        try {
            $result = VhostConnectionService::client()->redisKeys($db, $keyword, $page, $perPage);
        } catch (VhostApiException $e) {
            return response()->json(ApiResponse::error(50001, '键列表读取失败：' . $e->getMessage()));
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, '键列表读取失败：' . $e->getMessage()));
        }

        $items = array_map(function ($row) {
            if (! is_array($row)) {
                return null;
            }

            return [
                'key' => (string) ($row['key'] ?? $row['name'] ?? ''),
                'value' => (string) ($row['value'] ?? $row['val'] ?? ''),
                'type' => (string) ($row['type'] ?? $row['value_type'] ?? ''),
                'length' => $row['length'] ?? $row['value_length'] ?? $row['size'] ?? '',
                'ttl' => $row['ttl'] ?? $row['expire'] ?? $row['expires'] ?? -1,
            ];
        }, $result['items']);

        return response()->json(ApiResponse::success([
            'items' => array_values(array_filter($items, fn ($r) => $r !== null && $r['key'] !== '')),
            'total' => $result['total'],
        ]));
    }

    /** 删除单个 Redis 键 */
    public function redisKeyDelete(Request $request): JsonResponse
    {
        if (! $this->hasPermission('database.operate')) {
            return $this->forbidden('管理数据库');
        }

        [$db, $key, $error] = $this->validateRedisKey($request);
        if ($error !== null) {
            return response()->json(ApiResponse::error(40001, $error));
        }

        try {
            VhostConnectionService::client()->deleteRedisKey($db, $key);

            return response()->json(ApiResponse::success(null, '键已删除'));
        } catch (VhostApiException $e) {
            return response()->json(ApiResponse::error(50001, '删除失败：' . $e->getMessage()));
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, '删除失败：' . $e->getMessage()));
        }
    }

    /** 修改 string 类型 Redis 键的值 */
    public function redisKeyUpdate(Request $request): JsonResponse
    {
        if (! $this->hasPermission('database.operate')) {
            return $this->forbidden('管理数据库');
        }

        [$db, $key, $error] = $this->validateRedisKey($request);
        if ($error !== null) {
            return response()->json(ApiResponse::error(40001, $error));
        }

        $value = (string) $request->input('value', '');
        if (mb_strlen($value) > 1024 * 1024) {
            return response()->json(ApiResponse::error(40001, '值过长（上限 1MB）'));
        }

        try {
            VhostConnectionService::client()->updateRedisKey($db, $key, $value);

            return response()->json(ApiResponse::success(null, '键值已保存'));
        } catch (VhostApiException $e) {
            return response()->json(ApiResponse::error(50001, '保存失败：' . $e->getMessage()));
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, '保存失败：' . $e->getMessage()));
        }
    }

    /**
     * @return array{0:int,1:string,2:?string}
     */
    private function validateRedisKey(Request $request): array
    {
        $db = (int) $request->input('db', -1);
        $key = (string) $request->input('key', '');

        if ($db < 0 || $db > 15) {
            return [0, '', '数据库编号必须在 0-15 之间'];
        }
        if ($key === '' || mb_strlen($key) > 512) {
            return [0, '', '键名不能为空且不能超过 512 字符'];
        }

        return [$db, $key, null];
    }
}
