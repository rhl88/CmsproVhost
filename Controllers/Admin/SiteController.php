<?php

namespace App\Apps\CmsproVhost\Controllers\Admin;

use App\Apps\CmsproVhost\Models\SiteDatabase;
use App\Apps\CmsproVhost\Services\SiteDatabaseService;
use App\Apps\CmsproVhost\Services\VhostApiException;
use App\Apps\CmsproVhost\Services\VhostConnectionService;
use App\Http\Responses\ApiResponse;
use App\Models\AppModel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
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
            // 面板系统：linux 时前端按 /www/example.com 提示目录格式
            'os' => 'windows',
        ];

        try {
            $client = VhostConnectionService::client();
            try {
                $os = strtolower((string) ($client->ping()['os'] ?? ''));
                if (in_array($os, ['windows', 'linux'], true)) {
                    $data['os'] = $os;
                }
            } catch (Throwable) {
                // ping 失败不影响其余信息，后面按站点根目录形态兜底推断
            }

            $data['php_versions'] = $client->phpVersions();
            $data['sites_path'] = (string) ($client->sitesPath() ?? '');

            // 面板未返回系统时，按站点根目录形态推断（/ 开头为 Linux，盘符开头为 Windows）
            if ($data['os'] === 'windows') {
                $sitesPath = $data['sites_path'];
                if (str_starts_with($sitesPath, '/')) {
                    $data['os'] = 'linux';
                }
            }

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

        // Windows 与 Linux 面板都支持：Windows 用 D:/www/example.com，Linux 用 /www/example.com
        [$path, $pathError] = $this->normalizeSitePath((string) $data['path']);
        if ($pathError !== null) {
            return response()->json(ApiResponse::error(40001, $pathError));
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
            $client = VhostConnectionService::client();
            $siteId = $client->addSite(
                $domain,
                $path,
                $phpVersion,
                (string) ($data['ps'] ?? '')
            );

            // 建站即建库：库名 / 账号 / 密码由本应用生成并留存，管理页展示；
            // 建库失败不回滚站点，只把原因带回去。
            $db = SiteDatabaseService::ensure($siteId, $domain, $client);

            $payload = [
                'siteId' => $siteId,
                'database' => SiteDatabaseService::present($db['record']),
                'warning' => $db['warning'],
            ];

            return response()->json(ApiResponse::success($payload, '站点创建成功'));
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
        if ($siteId < 0) {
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

    /** 站点详情页（左侧导航：基本信息 / 域名 / 伪静态 / SSL） */
    public function manage(Request $request)
    {
        if (! $this->hasPermission('site.view')) {
            abort(403, '无权查看站点');
        }

        // 站点 ID 允许为 0：面板把 CmsPro 系统主站作为固定 id=0 的受保护站点返回，
        // 它同样要能进管理页（绑定域名、伪静态、SSL、文件）。只拒绝负数与空值。
        $rawId = $request->input('id');
        if ($rawId === null || $rawId === '') {
            abort(404, '站点不存在');
        }
        $siteId = (int) $rawId;
        if ($siteId < 0) {
            abort(404, '站点不存在');
        }

        $message = '站点不存在';
        $site = null;
        try {
            $site = $this->findSite(VhostConnectionService::client()->sites(), $siteId);
        } catch (Throwable $e) {
            $message = $e->getMessage();
        }

        if ($site === null) {
            abort(404, $message);
        }

        $preferredPhp = '83';
        try {
            $preferredPhp = (string) (VhostConnectionService::config()['preferred_php'] ?: '83');
        } catch (Throwable) {
        }

        return view('cmspro.vhost::Admin.sites.manage', [
            'site' => $site,
            'preferredPhp' => $preferredPhp,
            'database' => SiteDatabaseService::present(SiteDatabaseService::get($siteId)),
        ]);
    }

    /**
     * 详情页数据：站点行 + 附加域名 + 伪静态 + SSL。
     *
     * 任一子项失败不影响其余项返回，前端按分区各自提示。
     */
    public function detail(string $id): JsonResponse
    {
        if (! $this->hasPermission('site.view')) {
            return $this->forbidden('查看站点');
        }

        $siteId = (int) $id;
        if ($siteId < 0) {
            return response()->json(ApiResponse::error(40001, '站点 ID 无效'));
        }

        try {
            $client = VhostConnectionService::client();
            $site = $this->findSite($client->sites(), $siteId);
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, '站点信息读取失败：' . $e->getMessage()));
        }

        if ($site === null) {
            return response()->json(ApiResponse::error(40401, '站点不存在'));
        }

        $name = (string) ($site['name'] ?? '');
        $data = [
            'site' => $site,
            'domains' => [],
            'rewrite' => '',
            'ssl' => ['status' => false, 'key' => '', 'cert' => ''],
            'sslInfo' => [],
            'settings' => [],
            'config' => '',
            'domainPorts' => [],
            'database' => SiteDatabaseService::present(SiteDatabaseService::get($siteId)),
            'warnings' => [],
        ];

        try {
            $data['domains'] = $client->siteDomains($siteId);
        } catch (Throwable $e) {
            $data['warnings'][] = '域名列表读取失败：' . $e->getMessage();
        }

        try {
            $data['rewrite'] = $client->siteRewrite($siteId, $name);
        } catch (Throwable $e) {
            $data['warnings'][] = '伪静态读取失败：' . $e->getMessage();
        }

        try {
            $data['ssl'] = $client->siteSsl($siteId, $name);
        } catch (Throwable $e) {
            $data['warnings'][] = 'SSL 读取失败：' . $e->getMessage();
        }

        // 证书信息（颁发者/主体/有效期）由本地解析已部署的 PEM 得到，
        // 不依赖面板再做一次解析，旧面板同样可用。
        $data['sslInfo'] = $this->parseCertMeta((string) ($data['ssl']['cert'] ?? ''));

        // 面板 v8 聚合设置；旧面板（v7）没有该接口时降级为域名列表 + 默认值，
        // 页面其余 Tab 仍可基于 /site/config、/site/rewrite 等旧接口工作。
        try {
            $data['settings'] = $client->siteSettings($siteId);
        } catch (Throwable $e) {
            $data['warnings'][] = '站点设置读取失败（面板可能低于 1.1.2）：' . $e->getMessage();
        }

        try {
            $data['config'] = $client->siteConfig($siteId, $name);
        } catch (Throwable $e) {
            $data['warnings'][] = '站点配置文件读取失败：' . $e->getMessage();
        }

        // 归一化「域名 + 端口」列表：优先用 v8 设置，缺失时回落到域名列表（端口按 80）
        $ports = [];
        $seen = [];
        $rawPorts = is_array($data['settings']['domains'] ?? null) ? $data['settings']['domains'] : [];
        if ($rawPorts !== []) {
            foreach ($rawPorts as $row) {
                $domain = strtolower(trim((string) (is_array($row) ? ($row['domain'] ?? '') : '')));
                if ($domain === '' || isset($seen[$domain])) {
                    continue;
                }
                $seen[$domain] = true;
                $port = (int) (is_array($row) ? ($row['port'] ?? 80) : 80);
                $ports[] = ['domain' => $domain, 'port' => $port > 0 && $port <= 65535 ? $port : 80];
            }
        } else {
            foreach ($data['domains'] as $row) {
                $domain = strtolower(trim((string) (is_array($row) ? ($row['name'] ?? '') : '')));
                if ($domain === '' || isset($seen[$domain])) {
                    continue;
                }
                $seen[$domain] = true;
                $ports[] = ['domain' => $domain, 'port' => 80];
            }
        }
        $data['domainPorts'] = $ports;

        return response()->json(ApiResponse::success($data));
    }

    /**
     * 保存附加域名：前端提交完整目标列表，后端与面板现状做差集增删。
     * 主域名固定保留，不接受在此处增删。
     */
    public function syncDomains(Request $request, string $id): JsonResponse
    {
        if (! $this->hasPermission('site.operate')) {
            return $this->forbidden('管理站点');
        }

        $siteId = (int) $id;
        if ($siteId < 0) {
            return response()->json(ApiResponse::error(40001, '站点 ID 无效'));
        }

        $validated = $request->validate([
            'domains' => 'present|array|max:50',
            'domains.*' => ['string', 'max:255', 'regex:/^[A-Za-z0-9*._-]+$/'],
        ], [
            'domains.present' => '域名列表不能为空',
            'domains.max' => '附加域名最多 50 个',
            'domains.*.regex' => '域名只能包含字母、数字、点、连字符与 *',
        ]);

        $target = [];
        foreach ((array) $validated['domains'] as $domain) {
            $domain = strtolower(trim((string) $domain));
            if ($domain !== '') {
                $target[$domain] = true;
            }
        }
        $target = array_keys($target);

        try {
            $client = VhostConnectionService::client();
            $site = $this->findSite($client->sites(), $siteId);
            if ($site === null) {
                return response()->json(ApiResponse::error(40401, '站点不存在'));
            }

            $primary = strtolower((string) ($site['name'] ?? ''));
            $target = array_values(array_diff($target, [$primary]));

            $current = [];
            foreach ($client->siteDomains($siteId) as $row) {
                $name = strtolower(trim((string) (is_array($row) ? ($row['name'] ?? '') : '')));
                if ($name !== '' && $name !== $primary) {
                    $current[$name] = true;
                }
            }
            $current = array_keys($current);

            $remove = array_values(array_diff($current, $target));
            $add = array_values(array_diff($target, $current));

            foreach ($remove as $domain) {
                $client->deleteSiteDomain($siteId, $primary, $domain);
            }
            foreach ($add as $domain) {
                $client->addSiteDomain($siteId, $primary, $domain);
            }

            return response()->json(ApiResponse::success([
                'domains' => $client->siteDomains($siteId),
                'added' => $add,
                'removed' => $remove,
            ], '域名已保存'));
        } catch (VhostApiException $e) {
            return response()->json(ApiResponse::error(50001, '域名保存失败：' . $e->getMessage()));
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, '域名保存失败：' . $e->getMessage()));
        }
    }

    /** 保存伪静态规则（写入面板站点伪静态文件并重载 nginx） */
    public function saveRewrite(Request $request, string $id): JsonResponse
    {
        if (! $this->hasPermission('site.operate')) {
            return $this->forbidden('管理站点');
        }

        $siteId = (int) $id;
        if ($siteId < 0) {
            return response()->json(ApiResponse::error(40001, '站点 ID 无效'));
        }

        $validated = $request->validate([
            'rule' => 'present|string|max:20000',
        ], [
            'rule.present' => '伪静态规则不能为空',
            'rule.max' => '伪静态规则过长',
        ]);

        try {
            $client = VhostConnectionService::client();
            $site = $this->findSite($client->sites(), $siteId);
            if ($site === null) {
                return response()->json(ApiResponse::error(40401, '站点不存在'));
            }

            $client->setSiteRewrite($siteId, (string) ($site['name'] ?? ''), (string) $validated['rule']);

            return response()->json(ApiResponse::success(null, '伪静态已保存'));
        } catch (VhostApiException $e) {
            return response()->json(ApiResponse::error(50001, '伪静态保存失败：' . $e->getMessage()));
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, '伪静态保存失败：' . $e->getMessage()));
        }
    }

    /** 保存 SSL 证书（证书与私钥必须同时提供） */
    public function saveSsl(Request $request, string $id): JsonResponse
    {
        if (! $this->hasPermission('site.operate')) {
            return $this->forbidden('管理站点');
        }

        $siteId = (int) $id;
        if ($siteId < 0) {
            return response()->json(ApiResponse::error(40001, '站点 ID 无效'));
        }

        $validated = $request->validate([
            'cert' => 'nullable|string|max:100000',
            'key' => 'nullable|string|max:100000',
        ]);

        $cert = trim((string) ($validated['cert'] ?? ''));
        $key = trim((string) ($validated['key'] ?? ''));
        if ($cert === '' || $key === '') {
            return response()->json(ApiResponse::error(40001, '证书内容与私钥内容都必须填写'));
        }

        try {
            $client = VhostConnectionService::client();
            $site = $this->findSite($client->sites(), $siteId);
            if ($site === null) {
                return response()->json(ApiResponse::error(40401, '站点不存在'));
            }

            $client->setSiteSsl($siteId, (string) ($site['name'] ?? ''), $key, $cert);

            return response()->json(ApiResponse::success(null, 'SSL 证书已保存'));
        } catch (VhostApiException $e) {
            return response()->json(ApiResponse::error(50001, 'SSL 保存失败：' . $e->getMessage()));
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, 'SSL 保存失败：' . $e->getMessage()));
        }
    }

    /**
     * 聚合保存站点设置（面板 host API v8）。
     *
     * 只提交前端实际编辑过的键：面板按「字段是否出现」决定是否覆盖，
     * 未出现的键不会被清空，避免一个 Tab 保存把其它 Tab 的配置抹掉。
     */
    public function saveSettings(Request $request, string $id): JsonResponse
    {
        if (! $this->hasPermission('site.operate')) {
            return $this->forbidden('管理站点');
        }

        $siteId = (int) $id;
        if ($siteId < 0) {
            return response()->json(ApiResponse::error(40001, '站点 ID 无效'));
        }

        $validated = $request->validate([
            'domains' => 'sometimes|array|min:1|max:50',
            'domains.*.domain' => ['required', 'string', 'max:255', 'regex:/^[A-Za-z0-9*._-]+$/'],
            'domains.*.port' => 'nullable|integer|min:1|max:65535',
            'defaultDocs' => 'sometimes|array|max:50',
            'defaultDocs.*' => ['string', 'max:64', 'regex:/^[A-Za-z0-9._-]+$/'],
            'limit' => 'sometimes|array',
            'limit.enabled' => 'sometimes|boolean',
            'limit.conn' => 'nullable|integer|min:0|max:100000',
            'limit.rateKb' => 'nullable|integer|min:0|max:10240000',
            'limit.timeout' => 'nullable|integer|min:0|max:3600',
            'hotlink' => 'sometimes|array',
            'hotlink.enabled' => 'sometimes|boolean',
            'hotlink.exts' => 'sometimes|array|max:50',
            'hotlink.exts.*' => ['string', 'max:20', 'regex:/^[A-Za-z0-9]+$/'],
            'hotlink.domains' => 'sometimes|array|max:50',
            'hotlink.domains.*' => ['string', 'max:255'],
            'hotlink.emptyRef' => 'sometimes|boolean',
            'hotlink.return' => ['nullable', 'string', 'max:255', 'regex:#^(|403|404|https?://.+)$#'],
            'forceHttps' => 'sometimes|boolean',
            'openBasedir' => 'sometimes|boolean',
            'accessLog' => 'sometimes|boolean',
            'runPath' => 'nullable|string|max:255',
            'path' => 'nullable|string|max:1024',
        ], [
            'domains.min' => '至少需要保留一个域名',
            'domains.max' => '单站域名最多 50 个',
            'domains.*.domain.regex' => '域名只能包含字母、数字、点、连字符与 *',
            'defaultDocs.*.regex' => '默认文档只能包含字母、数字、点、下划线与连字符',
            'hotlink.exts.*.regex' => '防盗链后缀只能包含字母与数字（不带点）',
            'hotlink.return.regex' => '防盗链响应只能是 403、404 或 http(s) 资源地址',
        ]);

        $payload = [];
        if ($request->exists('domains')) {
            $payload['domains'] = array_map(static function (array $row): array {
                return [
                    'domain' => strtolower(trim((string) $row['domain'])),
                    'port' => (int) ($row['port'] ?? 80) ?: 80,
                ];
            }, (array) $validated['domains']);
        }
        if ($request->exists('defaultDocs')) {
            $docs = [];
            foreach ((array) $validated['defaultDocs'] as $doc) {
                $doc = trim((string) $doc);
                if ($doc !== '') {
                    $docs[] = $doc;
                }
            }
            $payload['defaultDocs'] = array_values(array_unique($docs));
        }
        if ($request->exists('limit')) {
            $limit = (array) ($validated['limit'] ?? []);
            $payload['limit'] = [
                'enabled' => (bool) ($limit['enabled'] ?? false),
                'conn' => max(0, (int) ($limit['conn'] ?? 0)),
                'rateKb' => max(0, (int) ($limit['rateKb'] ?? 0)),
                'timeout' => max(0, (int) ($limit['timeout'] ?? 0)),
            ];
        }
        if ($request->exists('hotlink')) {
            $hotlink = (array) ($validated['hotlink'] ?? []);
            $exts = [];
            foreach ((array) ($hotlink['exts'] ?? []) as $ext) {
                $ext = strtolower(ltrim(trim((string) $ext), '.'));
                if ($ext !== '') {
                    $exts[] = $ext;
                }
            }
            $domains = [];
            foreach ((array) ($hotlink['domains'] ?? []) as $domain) {
                $domain = trim((string) $domain);
                if ($domain !== '') {
                    $domains[] = $domain;
                }
            }
            $payload['hotlink'] = [
                'enabled' => (bool) ($hotlink['enabled'] ?? false),
                'exts' => array_values(array_unique($exts)),
                'domains' => array_values(array_unique($domains)),
                'emptyRef' => (bool) ($hotlink['emptyRef'] ?? false),
                'return' => trim((string) ($hotlink['return'] ?? '')),
            ];
        }
        foreach (['forceHttps', 'openBasedir', 'accessLog'] as $flag) {
            if ($request->exists($flag)) {
                $payload[$flag] = (bool) $validated[$flag];
            }
        }
        if ($request->exists('runPath')) {
            $runPath = trim((string) ($validated['runPath'] ?? ''));
            if (str_contains($runPath, '..')) {
                return response()->json(ApiResponse::error(40001, '运行目录不能包含 .. 跳转'));
            }
            $payload['runPath'] = $runPath;
        }
        if ($request->exists('path')) {
            $path = trim((string) ($validated['path'] ?? ''));
            if ($path === '') {
                return response()->json(ApiResponse::error(40001, '网站目录不能为空'));
            }
            $payload['path'] = $path;
        }

        if ($payload === []) {
            return response()->json(ApiResponse::error(40001, '没有需要保存的设置'));
        }

        try {
            $client = VhostConnectionService::client();
            if ($this->findSite($client->sites(), $siteId) === null) {
                return response()->json(ApiResponse::error(40401, '站点不存在'));
            }

            $client->saveSiteSettings($siteId, $payload);

            return response()->json(ApiResponse::success([
                'settings' => $client->siteSettings($siteId),
            ], '站点设置已保存'));
        } catch (VhostApiException $e) {
            return response()->json(ApiResponse::error(50001, '站点设置保存失败：' . $e->getMessage()));
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, '站点设置保存失败：' . $e->getMessage()));
        }
    }

    /** 子目录绑定：新增 / 更新（端口 + 独立伪静态）/ 删除 */
    public function dirBindingUpdate(Request $request, string $id): JsonResponse
    {
        if (! $this->hasPermission('site.operate')) {
            return $this->forbidden('管理站点');
        }

        $siteId = (int) $id;
        if ($siteId <= 0) {
            return response()->json(ApiResponse::error(40001, '站点 ID 无效'));
        }

        $validated = $request->validate([
            'op' => 'nullable|in:add,update,delete',
            'domain' => 'required|string|max:255',
            'dir' => 'required|string|max:255',
            'port' => 'nullable|integer|min:0|max:65535',
            'rewrite' => 'nullable|string|max:20000',
        ], [
            'domain.required' => '子目录绑定域名不能为空',
            'dir.required' => '子目录不能为空',
        ]);

        $op = (string) ($validated['op'] ?? 'update');
        $domain = trim((string) $validated['domain']);
        $dir = trim(str_replace('\\', '/', (string) $validated['dir']), '/');
        $port = (int) ($validated['port'] ?? 0);
        $rewrite = (string) ($validated['rewrite'] ?? '');

        if ($dir === '') {
            return response()->json(ApiResponse::error(40001, '子目录不能为站点根目录'));
        }
        if (str_contains($dir, '..')) {
            return response()->json(ApiResponse::error(40001, '子目录不能包含 .. 跳转'));
        }

        try {
            $client = VhostConnectionService::client();
            if ($this->findSite($client->sites(), $siteId) === null) {
                return response()->json(ApiResponse::error(40401, '站点不存在'));
            }

            if ($op === 'delete') {
                $client->deleteDirBinding($siteId, $domain, $dir);

                return response()->json(ApiResponse::success(null, '子目录绑定已删除'));
            }

            if ($op === 'add') {
                // add 接口只接收域名 + 子目录，端口与伪静态随后由 update 补齐
                $client->addDirBinding($siteId, $domain, $dir);
                if ($port > 0 || $rewrite !== '') {
                    $client->updateDirBinding($siteId, $domain, $dir, $port, $rewrite);
                }

                return response()->json(ApiResponse::success(null, '子目录绑定已添加'));
            }

            $client->updateDirBinding($siteId, $domain, $dir, $port, $rewrite);

            return response()->json(ApiResponse::success(null, '子目录绑定已更新'));
        } catch (VhostApiException $e) {
            return response()->json(ApiResponse::error(50001, '子目录绑定操作失败：' . $e->getMessage()));
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, '子目录绑定操作失败：' . $e->getMessage()));
        }
    }

    /**
     * 保存站点配置文件（nginx 站点 conf 整段）。
     *
     * 面板保存后会先 nginx -t 再 reload，失败自动回滚并回传原因；
     * 系统主站在 Windows 端不允许整段覆盖，错误会原样透出。
     */
    public function saveConfig(Request $request, string $id): JsonResponse
    {
        if (! $this->hasPermission('site.operate')) {
            return $this->forbidden('管理站点');
        }

        $siteId = (int) $id;
        if ($siteId < 0) {
            return response()->json(ApiResponse::error(40001, '站点 ID 无效'));
        }

        $validated = $request->validate([
            'content' => 'present|string|max:200000',
        ], [
            'content.present' => '配置内容不能为空',
            'content.max' => '配置内容过长（上限 200KB）',
        ]);

        try {
            $client = VhostConnectionService::client();
            $site = $this->findSite($client->sites(), $siteId);
            if ($site === null) {
                return response()->json(ApiResponse::error(40401, '站点不存在'));
            }

            $client->saveSiteConfig($siteId, (string) ($site['name'] ?? ''), (string) $validated['content']);

            return response()->json(ApiResponse::success(null, '配置文件已保存并重载 Web 服务'));
        } catch (VhostApiException $e) {
            return response()->json(ApiResponse::error(50001, '配置文件保存失败：' . $e->getMessage()));
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, '配置文件保存失败：' . $e->getMessage()));
        }
    }

    /** 站点日志：读末尾 N 行，可按关键字过滤 */
    public function logs(Request $request, string $id): JsonResponse
    {
        if (! $this->hasPermission('site.view')) {
            return $this->forbidden('查看站点日志');
        }

        $siteId = (int) $id;
        if ($siteId < 0) {
            return response()->json(ApiResponse::error(40001, '站点 ID 无效'));
        }

        $type = $request->input('type') === 'error' ? 'error' : 'access';
        $tail = (int) $request->input('tail', 200);
        $tail = max(20, min(2000, $tail));
        $keyword = trim((string) $request->input('keyword', ''));

        try {
            $client = VhostConnectionService::client();
            if ($this->findSite($client->sites(), $siteId) === null) {
                return response()->json(ApiResponse::error(40401, '站点不存在'));
            }

            $log = $client->siteLogs($siteId, $type, $tail);
            $lines = array_values(array_filter(
                array_map('strval', (array) ($log['lines'] ?? [])),
                static fn (string $line): bool => $keyword === '' || mb_stripos($line, $keyword) !== false
            ));

            return response()->json(ApiResponse::success([
                'path' => (string) ($log['path'] ?? ''),
                'lines' => $lines,
                'type' => $type,
                'keyword' => $keyword,
                'error' => (string) ($log['error'] ?? ''),
            ]));
        } catch (VhostApiException $e) {
            return response()->json(ApiResponse::error(50001, '日志读取失败：' . $e->getMessage()));
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, '日志读取失败：' . $e->getMessage()));
        }
    }

    /** 下载站点日志文件（响应/错误） */
    public function logDownload(Request $request, string $id)
    {
        if (! $this->hasPermission('site.view')) {
            return $this->forbidden('下载站点日志');
        }

        $siteId = (int) $id;
        if ($siteId < 0) {
            return response()->json(ApiResponse::error(40001, '站点 ID 无效'));
        }

        $type = $request->input('type') === 'error' ? 'error' : 'access';

        try {
            $client = VhostConnectionService::client();
            $file = $client->downloadSiteLog($siteId, $type);

            return response($file['body'], 200, [
                'Content-Type' => 'text/plain; charset=utf-8',
                'Content-Disposition' => 'attachment; filename="' . $this->safeFilename($file['filename'], 'site-' . $type . '.log') . '"',
            ]);
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, '日志下载失败：' . $e->getMessage()));
        }
    }

    /** 关闭站点 SSL（移除 443 与强制跳转，证书库记录保留） */
    public function sslDisable(Request $request, string $id): JsonResponse
    {
        if (! $this->hasPermission('site.operate')) {
            return $this->forbidden('管理站点');
        }

        $siteId = (int) $id;
        if ($siteId < 0) {
            return response()->json(ApiResponse::error(40001, '站点 ID 无效'));
        }

        try {
            $client = VhostConnectionService::client();
            if ($this->findSite($client->sites(), $siteId) === null) {
                return response()->json(ApiResponse::error(40401, '站点不存在'));
            }

            $client->disableSiteSsl($siteId);

            return response()->json(ApiResponse::success(null, 'SSL 已关闭（证书库记录保留，可重新部署）'));
        } catch (VhostApiException $e) {
            return response()->json(ApiResponse::error(50001, '关闭 SSL 失败：' . $e->getMessage()));
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, '关闭 SSL 失败：' . $e->getMessage()));
        }
    }

    /** 全局证书库列表 */
    public function certs(): JsonResponse
    {
        if (! $this->hasPermission('site.view')) {
            return $this->forbidden('查看证书库');
        }

        try {
            return response()->json(ApiResponse::success([
                'items' => VhostConnectionService::client()->siteCerts(),
            ]));
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, '证书库读取失败：' . $e->getMessage()));
        }
    }

    /** 保存证书到证书库（PEM 粘贴；面板解析有效期与域名） */
    public function certSave(Request $request): JsonResponse
    {
        if (! $this->hasPermission('site.operate')) {
            return $this->forbidden('管理站点');
        }

        $validated = $request->validate([
            'name' => 'nullable|string|max:100',
            'brand' => 'nullable|string|max:50',
            'domains' => 'nullable|string|max:1000',
            'cert' => 'required|string|max:100000',
            'key' => 'required|string|max:100000',
        ], [
            'cert.required' => '证书内容不能为空',
            'key.required' => '私钥内容不能为空',
        ]);

        try {
            $row = VhostConnectionService::client()->saveSiteCert([
                'name' => trim((string) ($validated['name'] ?? '')),
                'brand' => trim((string) ($validated['brand'] ?? '')),
                'domains' => trim((string) ($validated['domains'] ?? '')),
                'cert' => (string) $validated['cert'],
                'key' => (string) $validated['key'],
            ]);

            return response()->json(ApiResponse::success($row, '证书已保存到证书库'));
        } catch (VhostApiException $e) {
            return response()->json(ApiResponse::error(50001, '证书保存失败：' . $e->getMessage()));
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, '证书保存失败：' . $e->getMessage()));
        }
    }

    /** 从证书库删除（只删库与文件，已部署到站点的副本不受影响） */
    public function certDelete(string $id): JsonResponse
    {
        if (! $this->hasPermission('site.operate')) {
            return $this->forbidden('管理站点');
        }

        try {
            VhostConnectionService::client()->deleteSiteCert((int) $id);

            return response()->json(ApiResponse::success(null, '证书已从证书库删除'));
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, '证书删除失败：' . $e->getMessage()));
        }
    }

    /** 部署证书库中的证书到站点（启用 443） */
    public function certDeploy(Request $request, string $id): JsonResponse
    {
        if (! $this->hasPermission('site.operate')) {
            return $this->forbidden('管理站点');
        }

        $siteId = (int) $request->input('siteid', 0);
        if ($siteId < 0) {
            return response()->json(ApiResponse::error(40001, '站点 ID 无效'));
        }

        try {
            $client = VhostConnectionService::client();
            if ($this->findSite($client->sites(), $siteId) === null) {
                return response()->json(ApiResponse::error(40401, '站点不存在'));
            }

            $client->deploySiteCert($siteId, (int) $id);

            return response()->json(ApiResponse::success(null, '证书已部署，站点已启用 HTTPS'));
        } catch (VhostApiException $e) {
            return response()->json(ApiResponse::error(50001, '证书部署失败：' . $e->getMessage()));
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, '证书部署失败：' . $e->getMessage()));
        }
    }

    /** 下载证书库文件：type=cert|key */
    public function certDownload(Request $request, string $id)
    {
        if (! $this->hasPermission('site.view')) {
            return $this->forbidden('下载证书');
        }

        $type = $request->input('type') === 'key' ? 'key' : 'cert';

        try {
            $file = VhostConnectionService::client()->downloadCert((int) $id, $type);

            return response($file['body'], 200, [
                'Content-Type' => 'text/plain; charset=utf-8',
                'Content-Disposition' => 'attachment; filename="' . $this->safeFilename($file['filename'], 'cert.' . ($type === 'key' ? 'key' : 'pem')) . '"',
            ]);
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, '证书下载失败：' . $e->getMessage()));
        }
    }

    /** 伪静态模板列表（内置 + 另存） */
    public function rewriteTemplates(): JsonResponse
    {
        if (! $this->hasPermission('site.view')) {
            return $this->forbidden('查看伪静态模板');
        }

        return response()->json(ApiResponse::success([
            'items' => \App\Apps\CmsproVhost\Services\RewriteTemplateService::all(),
        ]));
    }

    /** 另存伪静态模板 */
    public function rewriteTemplateSave(Request $request): JsonResponse
    {
        if (! $this->hasPermission('site.operate')) {
            return $this->forbidden('管理站点');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:60',
            'content' => 'present|string|max:20000',
        ], [
            'name.required' => '模板名称不能为空',
            'content.present' => '模板内容不能为空',
        ]);

        $content = (string) $validated['content'];
        // 模板只作为 server 级片段使用，块级指令在面板保存时会被拒绝；这里提前拦截，
        // 避免把一份注定无法应用的模板存进模板库。
        if (preg_match('/^\s*(server|http|upstream|map|geo)\s*[{]/mi', $content) === 1) {
            return response()->json(ApiResponse::error(40001, '模板不能包含 server/http/upstream/map/geo 块级指令'));
        }

        try {
            $name = \App\Apps\CmsproVhost\Services\RewriteTemplateService::save(
                (string) $validated['name'],
                $content
            );

            return response()->json(ApiResponse::success(['name' => $name], '模板已另存'));
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, '模板保存失败：' . $e->getMessage()));
        }
    }

    /** 删除另存模板（内置模板不可删） */
    public function rewriteTemplateDelete(Request $request): JsonResponse
    {
        if (! $this->hasPermission('site.operate')) {
            return $this->forbidden('管理站点');
        }

        $name = trim((string) $request->input('name', ''));
        if ($name === '') {
            return response()->json(ApiResponse::error(40001, '模板名称不能为空'));
        }

        if (! \App\Apps\CmsproVhost\Services\RewriteTemplateService::delete($name)) {
            return response()->json(ApiResponse::error(40401, '模板不存在，或属于内置模板（不可删除）'));
        }

        return response()->json(ApiResponse::success(null, '模板已删除'));
    }

    /** 下载文件名只保留安全字符，避免响应头注入 */
    private function safeFilename(string $name, string $fallback): string
    {
        $name = preg_replace('/[^\p{L}\p{N}._-]+/u', '_', trim($name)) ?? '';
        $name = trim($name, '._');

        return $name === '' ? $fallback : $name;
    }

    /** 解析已部署证书的展示信息（主体/颁发者/有效期/剩余天数） */
    private function parseCertMeta(string $pem): array
    {
        if ($pem === '' || ! function_exists('openssl_x509_parse')) {
            return [];
        }
        if (preg_match('/-----BEGIN CERTIFICATE-----.+?-----END CERTIFICATE-----/s', $pem, $m) !== 1) {
            return [];
        }
        $info = @openssl_x509_parse($m[0]);
        if (! is_array($info)) {
            return [];
        }

        $from = (int) ($info['validFrom_time_t'] ?? 0);
        $to = (int) ($info['validTo_time_t'] ?? 0);

        return [
            'subject' => (string) ($info['subject']['CN'] ?? ''),
            'issuer' => (string) ($info['issuer']['O'] ?? ($info['issuer']['CN'] ?? '')),
            'from' => $from > 0 ? date('Y-m-d', $from) : '',
            'to' => $to > 0 ? date('Y-m-d', $to) : '',
            'days' => $to > 0 ? (int) floor(($to - time()) / 86400) : 0,
            'serial' => (string) ($info['serialNumberHex'] ?? ($info['serialNumber'] ?? '')),
        ];
    }

    /**
     * 运行目录候选：站点目录下的一级子目录。
     *
     * 面板暂时不可达时仍返回成功（空列表 + warning），前端保留手动输入，
     * 不阻断保存运行目录。
     */
    public function directories(string $id): JsonResponse
    {
        if (! $this->hasPermission('site.view')) {
            return $this->forbidden('查看站点目录');
        }

        $siteId = (int) $id;
        if ($siteId < 0) {
            return response()->json(ApiResponse::error(40001, '站点 ID 无效'));
        }

        $data = [
            'path' => '',
            'items' => [['name' => '/', 'title' => '站点根目录（/）']],
            'warning' => '',
        ];

        try {
            $client = VhostConnectionService::client();
            $site = $this->findSite($client->sites(), $siteId);
        } catch (Throwable $e) {
            $data['warning'] = '站点信息读取失败：' . $e->getMessage();

            return response()->json(ApiResponse::success($data, '目录列表读取失败，可手动填写'));
        }

        if ($site === null) {
            return response()->json(ApiResponse::error(40401, '站点不存在'));
        }

        $path = trim((string) ($site['path'] ?? ''));
        $data['path'] = $path;
        if ($path === '') {
            $data['warning'] = '该站点未记录站点目录';

            return response()->json(ApiResponse::success($data, '无法列出站点目录，可手动填写'));
        }

        try {
            $dirs = [];
            foreach ($client->fileList($path) as $item) {
                $name = trim((string) ($item['name'] ?? ''));
                if ($name === '' || $name === '.' || $name === '..') {
                    continue;
                }
                if (empty($item['is_dir'])) {
                    continue;
                }
                $dirs[] = ['name' => '/' . $name, 'title' => $name];
            }

            usort($dirs, static fn (array $a, array $b): int => strnatcasecmp($a['title'], $b['title']));
            $data['items'] = array_merge($data['items'], array_slice($dirs, 0, 300));

            return response()->json(ApiResponse::success($data));
        } catch (Throwable $e) {
            $data['warning'] = '目录列表读取失败：' . $e->getMessage();

            return response()->json(ApiResponse::success($data, '目录列表读取失败，可手动填写'));
        }
    }

    /**
     * 网站目录树：按绝对路径懒加载子目录。
     *
     * 与 directories() 不同，这里不限制在站点根目录内，供「选择目录」弹窗浏览
     * 面板可访问的磁盘目录；仅返回目录，文件不进入树。
     */
    public function browseDirectories(Request $request, string $id): JsonResponse
    {
        if (! $this->hasPermission('site.view')) {
            return $this->forbidden('查看站点目录');
        }

        $siteId = (int) $id;
        if ($siteId <= 0) {
            return response()->json(ApiResponse::error(40001, '站点 ID 无效'));
        }

        $path = trim((string) $request->query('path', ''));
        if (! $this->isAbsoluteDirPath($path)) {
            return response()->json(ApiResponse::error(40001, '请输入有效的绝对目录路径'));
        }

        try {
            $client = VhostConnectionService::client();
            $site = $this->findSite($client->sites(), $siteId);
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, '站点信息读取失败：' . $e->getMessage()));
        }

        if ($site === null) {
            return response()->json(ApiResponse::error(40401, '站点不存在'));
        }

        try {
            $dirs = [];
            foreach ($client->fileList($path) as $item) {
                $name = trim((string) ($item['name'] ?? ''));
                if ($name === '' || $name === '.' || $name === '..' || empty($item['is_dir'])) {
                    continue;
                }

                $fullPath = trim((string) ($item['path'] ?? ''));
                if (! $this->isAbsoluteDirPath($fullPath)) {
                    $fullPath = $this->joinDirPath($path, $name);
                } else {
                    $fullPath = str_replace('\\', '/', $fullPath);
                }

                $dirs[] = [
                    'name' => $name,
                    'path' => $fullPath,
                    'title' => $name,
                ];
            }

            usort($dirs, static fn (array $a, array $b): int => strnatcasecmp($a['name'], $b['name']));

            return response()->json(ApiResponse::success([
                'path' => str_replace('\\', '/', $path),
                'parent' => $this->parentDirPath($path),
                'items' => $dirs,
            ]));
        } catch (VhostApiException $e) {
            return response()->json(ApiResponse::error(50001, '读取目录失败：' . $e->getMessage()));
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, '读取目录失败：' . $e->getMessage()));
        }
    }

    private function isAbsoluteDirPath(string $path): bool
    {
        $path = trim($path);
        if ($path === '') {
            return false;
        }

        if (str_starts_with($path, '/')) {
            return true;
        }

        return strlen($path) >= 3
            && ctype_alpha($path[0])
            && $path[1] === ':'
            && in_array($path[2], ['/', '\\'], true);
    }

    private function joinDirPath(string $base, string $name): string
    {
        return rtrim(str_replace('\\', '/', $base), '/') . '/' . $name;
    }

    private function parentDirPath(string $path): ?string
    {
        $clean = rtrim(str_replace('\\', '/', trim($path)), '/');
        if ($clean === '' || preg_match('/^[A-Za-z]:$/', $clean) === 1) {
            return null;
        }

        $pos = strrpos($clean, '/');
        if ($pos === false) {
            return null;
        }
        if ($pos === 0) {
            return '/';
        }

        $parent = substr($clean, 0, $pos);
        if (preg_match('/^[A-Za-z]:$/', $parent) === 1) {
            $parent .= '/';
        }

        return $parent;
    }

    /**
     * 为已有站点补建数据库（幂等：已建库直接返回现有凭据）。
     *
     * 老站点在「建站即建库」上线前创建，没有凭据记录，管理页用此接口补齐。
     */
    public function createDatabase(string $id): JsonResponse
    {
        if (! $this->hasPermission('site.operate')) {
            return $this->forbidden('管理站点');
        }

        $siteId = (int) $id;
        if ($siteId < 0) {
            return response()->json(ApiResponse::error(40001, '站点 ID 无效'));
        }

        try {
            $client = VhostConnectionService::client();
            $site = $this->findSite($client->sites(), $siteId);
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, '站点信息读取失败：' . $e->getMessage()));
        }

        if ($site === null) {
            return response()->json(ApiResponse::error(40401, '站点不存在'));
        }

        $domain = (string) ($site['name'] ?? '');
        $db = SiteDatabaseService::ensure($siteId, $domain, $client);
        if ($db['warning'] !== '') {
            return response()->json(ApiResponse::error(50001, $db['warning']));
        }

        return response()->json(ApiResponse::success(
            ['database' => SiteDatabaseService::present($db['record'])],
            '数据库已就绪'
        ));
    }

    /**
     * 重设站点数据库密码。
     *
     * 面板 api_version >= 3 时走 POST /host/v1/site/database：面板生成强密码、
     * 连同站点 .env 一起改，并把新密码回传给本应用留存；旧面板没有该接口，
     * 回落到 database/password + 本应用生成密码。
     */
    public function resetDatabase(string $id): JsonResponse
    {
        if (! $this->hasPermission('site.operate')) {
            return $this->forbidden('管理站点');
        }

        $siteId = (int) $id;
        if ($siteId < 0) {
            return response()->json(ApiResponse::error(40001, '站点 ID 无效'));
        }

        $local = SiteDatabaseService::get($siteId);
        if ($local === null) {
            return response()->json(ApiResponse::error(40001, '该站点还没有数据库凭据，请先创建数据库'));
        }

        try {
            $client = VhostConnectionService::client();
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, '面板连接失败：' . $e->getMessage()));
        }

        $warning = '';
        $recordId = (int) $local->db_record_id;

        try {
            $result = $client->resetSiteDatabasePassword($siteId, null, true);
            $newPassword = (string) ($result['password'] ?? '');
            if ($newPassword === '') {
                throw new VhostApiException('面板未回传新密码');
            }
            $warning = (string) ($result['warning'] ?? '');
            $recordId = (int) ($result['id'] ?? $recordId);
        } catch (Throwable) {
            // 旧面板回落：自建密码 + database/password
            $newPassword = Str::random(16);
            try {
                $client->setDatabasePassword($recordId, (string) $local->db_name, (string) $local->db_user, $newPassword);
            } catch (Throwable $e) {
                return response()->json(ApiResponse::error(50001, '密码重设失败：' . $e->getMessage()));
            }
            $warning = '面板版本较旧（未提供 site/database），密码由本站点生成，未同步站点 .env';
        }

        $record = SiteDatabaseService::replacePassword($siteId, $newPassword, $recordId);

        return response()->json(ApiResponse::success([
            'database' => SiteDatabaseService::present($record ?? $local),
            'password' => $newPassword,
            'warning' => $warning,
        ], '密码已重设'));
    }

    /**
     * 打开当前站点的文件浏览页。
     *
     * 站点目录在「文件管理器」根目录内时直接可按相对路径浏览；在根目录之外必须
     * 开启文件管理器的「跨目录」（依赖「本地服务」Go 进程，不受 open_basedir 限制），
     * 否则按相对路径解析只会得到「超出允许范围」。
     */
    public function files(string $id): JsonResponse
    {
        if (! $this->hasPermission('site.view')) {
            return $this->forbidden('查看站点文件');
        }

        $siteId = (int) $id;
        if ($siteId < 0) {
            return response()->json(ApiResponse::error(40001, '站点 ID 无效'));
        }

        try {
            $site = $this->findSite(VhostConnectionService::client()->sites(), $siteId);
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, '站点信息读取失败：' . $e->getMessage()));
        }

        if ($site === null) {
            return response()->json(ApiResponse::error(40401, '站点不存在'));
        }

        $path = trim((string) ($site['path'] ?? ''));
        if ($path === '') {
            return response()->json(ApiResponse::error(40001, '该站点未记录站点目录，无法打开文件浏览'));
        }

        // 1) 文件管理器应用：未安装 / 未启用分别给出可执行提示
        $fileAppId = 'cmspro.filemanager';
        try {
            $installed = AppModel::where('app_id', $fileAppId)->installed()->exists();
            $enabled = $installed && AppModel::where('app_id', $fileAppId)->enabled()->exists();
        } catch (Throwable) {
            $installed = false;
            $enabled = false;
        }

        if (! $installed) {
            return response()->json(ApiResponse::error(
                40002,
                '未安装「文件管理器」应用：请先在应用市场安装 cmspro.filemanager 并启用后重试',
                ['action_url' => '/admin/apps', 'action_text' => '前往应用市场']
            ));
        }
        if (! $enabled) {
            return response()->json(ApiResponse::error(
                40002,
                '「文件管理器」应用已安装但未启用，请先启用后再打开站点文件',
                ['action_url' => '/admin/apps', 'action_text' => '前往应用列表']
            ));
        }

        $crossService = '\App\Apps\CmsproFilemanager\Services\CrossDirectoryService';
        $pathSecurity = '\App\Apps\CmsproFilemanager\Services\PathSecurityService';
        if (! class_exists($crossService)) {
            return response()->json(ApiResponse::error(
                40002,
                '当前「文件管理器」版本不支持跨目录浏览，请升级到最新版本',
                ['action_url' => '/admin/apps', 'action_text' => '前往应用列表']
            ));
        }

        // 2) 站点目录在文件管理器根目录内 → 不需要跨目录
        $root = '';
        if (class_exists($pathSecurity)) {
            try {
                $root = (string) app($pathSecurity)->getRootPath();
            } catch (Throwable) {
                $root = '';
            }
        }

        $relative = $this->relativeInsideRoot($path, $root);
        if ($relative !== null) {
            return response()->json(ApiResponse::success([
                'url' => '/admin/cmspro/filemanager/files?path=' . rawurlencode($relative),
                'path' => $path,
                'mode' => 'root',
            ]));
        }

        // 3) 站外目录：必须开启跨目录并具备「查看」权限
        if (! $crossService::enabled()) {
            return response()->json(ApiResponse::error(
                40003,
                '站点目录「' . $path . '」在文件管理器根目录之外：请到「文件管理器 → 应用设置 → 跨目录」开启跨目录（依赖「本地服务」应用）后重试',
                ['action_url' => '/admin/cmspro/filemanager/settings', 'action_text' => '前往文件管理器设置']
            ));
        }
        if (! $crossService::can('view')) {
            return response()->json(ApiResponse::error(
                40003,
                '跨目录「查看」权限未开启，请到「文件管理器 → 应用设置 → 跨目录」勾选「查看」后重试',
                ['action_url' => '/admin/cmspro/filemanager/settings', 'action_text' => '前往文件管理器设置']
            ));
        }

        return response()->json(ApiResponse::success([
            'url' => '/admin/cmspro/filemanager/files?path=' . rawurlencode($path),
            'path' => $path,
            'mode' => 'cross',
        ]));
    }

    /**
     * 目标路径是否在根目录内：在则返回相对路径（与根相同返回空串），否则返回 null
     */
    private function relativeInsideRoot(string $path, string $root): ?string
    {
        if (trim($root) === '') {
            return null;
        }

        $strip = static fn (string $p): string => rtrim(str_replace('\\', '/', trim($p)), '/');
        $abs = $strip($path);
        $base = $strip($root);

        if ($base === '' || $abs === '') {
            return null;
        }

        // Windows 路径大小写不敏感，比较时统一小写，返回的仍是原路径片段
        $cmpAbs = PHP_OS_FAMILY === 'Windows' ? strtolower($abs) : $abs;
        $cmpBase = PHP_OS_FAMILY === 'Windows' ? strtolower($base) : $base;

        if ($cmpAbs === $cmpBase) {
            return '';
        }

        if (str_starts_with($cmpAbs, $cmpBase . '/')) {
            return ltrim(substr($abs, strlen($base)), '/');
        }

        return null;
    }

    /**
     * 规范化站点目录并校验：兼容 Windows（D:/www/example.com）与 Linux（/www/example.com）。
     *
     * @return array{0:string,1:?string} [规范化后的路径, 错误提示（无错误时为 null）]
     */
    private function normalizeSitePath(string $raw): array
    {
        $raw = trim($raw);
        $absHint = '站点目录需为绝对路径：Windows 如 D:/www/example.com，Linux 如 /www/example.com';

        if ($raw === '' || str_contains($raw, "\0")) {
            return ['', $absHint];
        }

        if (preg_match('#^[A-Za-z]:[\\\\/]#', $raw)) {
            // Windows 盘符路径：反斜杠统一成正斜杠，折叠重复斜杠并去掉尾部斜杠
            $path = rtrim(preg_replace('#//+#', '/', str_replace('\\', '/', $raw)), '/');
            if (! preg_match('#^[A-Za-z]:/[^/]#', $path)) {
                return ['', '站点目录不能为盘符根目录'];
            }
        } elseif (str_starts_with($raw, '/')) {
            // Linux 绝对路径：不做反斜杠替换（反斜杠在 Linux 是合法文件名字符）
            $path = rtrim(preg_replace('#//+#', '/', $raw), '/');
            if ($path === '') {
                return ['', '站点目录不能为系统根目录'];
            }
        } else {
            return ['', $absHint];
        }

        if (preg_match('#(^|/)\.\.?(/|$)#', $path)) {
            return ['', '站点目录不允许包含 . 或 .. 路径片段'];
        }

        return [$path, null];
    }

    /** 从面板站点列表按 ID 取站点行 */
    private function findSite(array $sites, int $id): ?array
    {
        foreach ($sites as $row) {
            if (is_array($row) && (int) ($row['id'] ?? 0) === $id) {
                return $row;
            }
        }

        return null;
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

            $rows = array_values(array_slice($sites, ($page - 1) * $perPage, $perPage));

            return response()->json([
                'code' => 0,
                'msg' => '',
                'count' => $total,
                'data' => $this->attachDatabaseSummary($rows),
            ]);
        } catch (VhostApiException $e) {
            return response()->json(ApiResponse::error(50001, $e->getMessage()));
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, '站点列表读取失败：' . $e->getMessage()));
        }
    }

    /**
     * 为列表行附加数据库摘要（只给库名与账号，不含密码）。
     *
     * list 直接透传面板 /host/v1/site/list 的数据，本身不带库信息，
     * 而删除站点的确认弹层要判断「该站点是否关联数据库」，故按当前页批量补齐，
     * 避免逐行查库造成 N+1；密码等敏感字段一律不进列表接口。
     */
    private function attachDatabaseSummary(array $rows): array
    {
        if ($rows === [] || ! SiteDatabaseService::tableExists()) {
            return $rows;
        }

        $ids = [];
        foreach ($rows as $row) {
            $id = (int) ($row['id'] ?? 0);
            if ($id > 0) {
                $ids[] = $id;
            }
        }
        if ($ids === []) {
            return $rows;
        }

        $records = SiteDatabase::query()->whereIn('site_id', $ids)->get()->keyBy('site_id');

        foreach ($rows as &$row) {
            $record = $records->get((int) ($row['id'] ?? 0));
            $row['db'] = $record === null ? null : [
                'db_name' => (string) $record->db_name,
                'db_user' => (string) $record->db_user,
            ];
        }
        unset($row);

        return $rows;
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
        // 系统主站（面板自带站点）固定 id=0：删除与启停会拆掉控制面板本身，必须拒绝；
        // 其余写操作（域名绑定、伪静态、SSL）走独立接口，主站已与普通站点同等可用。
        if ($siteId === 0) {
            return response()->json(ApiResponse::error(
                40301,
                '这是 CmsPro 系统主站（控制面板与后台所在站点），受保护：不能删除或停用；绑定域名、伪静态、SSL 请进「管理」设置。'
            ));
        }
        if ($siteId < 0) {
            return response()->json(ApiResponse::error(40001, '站点 ID 无效'));
        }
        $validated = $request->validate([
            'domain' => 'nullable|string|max:255',
            'delete_dir' => 'nullable|boolean',
            'drop_database' => 'nullable|boolean',
        ]);
        $domain = (string) ($validated['domain'] ?? '');
        $deleteDir = (bool) ($validated['delete_dir'] ?? false);
        $dropDatabase = (bool) ($validated['drop_database'] ?? false);

        try {
            $client = VhostConnectionService::client();
            $warnings = [];
            $databaseDropped = false;
            $dirRemoved = null;

            if ($action === 'start') {
                $client->startSite($siteId, $domain);
            } elseif ($action === 'stop') {
                $client->stopSite($siteId, $domain);
            } else {
                // 删库前先解析面板数据库 ID：本地缓存缺失时按库名回查
                $dbRecord = SiteDatabaseService::get($siteId);
                $dbName = (string) ($dbRecord?->db_name ?? '');
                $dbUser = (string) ($dbRecord?->db_user ?? '');
                $dbId = (int) ($dbRecord?->db_record_id ?? 0);

                if ($dropDatabase) {
                    if ($dbId <= 0 && $dbName !== '') {
                        $found = $client->findDatabase($dbName);
                        if (is_array($found)) {
                            $dbId = (int) ($found['id'] ?? $found['record_id'] ?? 0);
                        }
                    }

                    if ($dbId <= 0) {
                        return response()->json(ApiResponse::error(
                            40001,
                            '未找到该站点关联的面板数据库记录，无法删除数据库；可取消勾选「数据库」后仅删除站点配置'
                        ));
                    }

                    try {
                        $client->deleteDatabase($dbId, $siteId, $dbName, $dbUser);
                        $databaseDropped = true;
                    } catch (VhostApiException $e) {
                        // 面板库记录已不存在时视为已删除，不阻断站点删除
                        if (str_contains($e->getMessage(), '不存在') || str_contains(strtolower($e->getMessage()), 'not found')) {
                            $warnings[] = '数据库在面板中已不存在，跳过删除';
                        } else {
                            throw $e;
                        }
                    }
                }

                $result = [];
                try {
                    $result = $client->deleteSite($siteId, $domain, $deleteDir);
                    if (array_key_exists('dir_removed', $result)) {
                        $dirRemoved = (bool) $result['dir_removed'];
                    }
                } catch (VhostApiException $e) {
                    // Windows 面板删站时目录删除失败会返回 ok:false，但站点记录与 Nginx 配置已删除
                    if ($deleteDir && str_contains($e->getMessage(), '站点已删除')) {
                        $dirRemoved = false;
                        $warnings[] = $e->getMessage();
                    } else {
                        throw $e;
                    }
                }

                // 站点删除成功（或目录删除失败但站点记录已删）后清掉本地数据库凭据缓存
                SiteDatabaseService::forget($siteId);

                $message = $label . '成功';
                if ($deleteDir && $dirRemoved === false) {
                    // 面板回传的具体原因（如 .user.ini 的 immutable 解不开导致目录残留），
                    // 有就拼出来，避免只给一句「请手动检查目录」让人无从下手。
                    $detail = trim((string) ($result['message'] ?? ''));
                    $message = '站点配置已删除，但网站目录删除失败' . ($detail !== '' ? '：' . $detail : '，请手动检查目录');
                }

                return response()->json(ApiResponse::success([
                    'dir_removed' => $dirRemoved,
                    'database_dropped' => $databaseDropped,
                    'warnings' => $warnings,
                ], $message));
            }

            return response()->json(ApiResponse::success(null, $label . '成功'));
        } catch (VhostApiException $e) {
            return response()->json(ApiResponse::error(50001, $label . '失败：' . $e->getMessage()));
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, $label . '失败：' . $e->getMessage()));
        }
    }
}
