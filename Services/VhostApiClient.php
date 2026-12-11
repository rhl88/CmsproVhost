<?php

namespace App\Apps\CmsproVhost\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * 虚拟主机 API 客户端（CmsProPC 控制面板驱动）。
 *
 * 本应用为轻量桥接应用：封装 CmsProPC 常驻控制面板（默认 127.0.0.1:9502）
 * 开放的 /host/v1/* 接口，供 CmsproSaas 等上层应用通过能力注册调度。
 * 鉴权使用面板「设置」中生成的 API 密钥（X-Api-Key 请求头），与面板 Cookie 体系隔离。
 *
 * 实现与宝塔面板客户端一致的能力面（站点/数据库/文件/计划任务/服务），
 * 上层服务无需关心面板类型。Go 端统一返回 {ok, data, message}，
 * 本类归一化 data 并按同一契约适配（null / bool / int / 数组）。
 */
class VhostApiClient
{
    private const DEFAULT_TIMEOUT = 30;

    private const DEFAULT_RETRY = 1;

    private string $baseUrl;

    private string $apiKey;

    private int $timeout;

    private int $retry;

    public function __construct(object $panel, int $timeout = self::DEFAULT_TIMEOUT, int $retry = self::DEFAULT_RETRY)
    {
        $this->baseUrl = rtrim(trim((string) $panel->api_url), '/');
        // api_sk 由 Panel 模型的 encrypted cast 自动解密
        $this->apiKey = (string) ($panel->api_sk ?? '');
        $this->timeout = max(1, $timeout);
        $this->retry = max(0, $retry);

        if ($this->baseUrl === '') {
            throw new VhostApiException('CmsProPC 面板接口地址为空，请先完善面板配置', 'init');
        }
        if ($this->apiKey === '') {
            throw new VhostApiException('CmsProPC 面板 API 密钥为空，请在面板「设置」中复制密钥', 'init');
        }
    }

    /**
     * 统一请求入口：GET 走 query，POST 走 JSON；失败按配置重试。
     * 返回接口 data 字段（无 data 时返回 null）。
     */
    private function request(string $path, array $params = [], bool $post = false, ?int $timeout = null, ?int $retry = null): mixed
    {
        $json = $this->requestEnvelope($path, $params, $post, $timeout, $retry);

        return $json['data'] ?? null;
    }

    /**
     * 返回完整响应体（`ok` / `data` / 顶层附加字段）。
     *
     * 个别接口（如 site/database 改密）把 `warning`、`env_synced` 放在顶层，
     * 只取 data 会丢掉这些提示，故单独暴露整包。
     *
     * @return array<string,mixed>
     */
    private function requestEnvelope(string $path, array $params = [], bool $post = false, ?int $timeout = null, ?int $retry = null): array
    {
        $url = $this->baseUrl . $path;
        $lastError = '未知错误';

        // 只有 GET 才允许自动重试：POST 多为建站、删站、迁移数据目录、装扩展等
        // 非幂等写操作，第一次已在面板执行成功但 HTTP 超时/断连时，重试会重复执行。
        $maxAttempt = $retry ?? ($post ? 0 : $this->retry);
        for ($attempt = 0; $attempt <= $maxAttempt; $attempt++) {
            try {
                /** @var PendingRequest $http */
                $http = Http::timeout($timeout ?? $this->timeout)
                    ->withHeaders(['X-Api-Key' => $this->apiKey, 'Accept' => 'application/json'])
                    ->withoutVerifying();
                $response = $post ? $http->asJson()->post($url, $params) : $http->get($url, $params);

                if (!$response->successful()) {
                    throw new VhostApiException(
                        'CmsProPC API HTTP ' . $response->status() . '：' . mb_substr($response->body(), 0, 200),
                        $path
                    );
                }
                $json = $response->json();
                if (!is_array($json)) {
                    throw new VhostApiException('CmsProPC API 返回格式异常', $path);
                }
                if (empty($json['ok'])) {
                    throw new VhostApiException((string) ($json['message'] ?? 'CmsProPC API 调用失败'), $path);
                }

                return $json;
            } catch (VhostApiException $e) {
                throw $e;
            } catch (Throwable $e) {
                $lastError = $e->getMessage();
            }
        }

        throw new VhostApiException('CmsProPC API 请求失败：' . $lastError, $path);
    }

    // ══ 系统 ══════════════════════════════════════════════════════════

    public function ping(): array
    {
        $result = $this->request('/host/v1/ping', [], true);

        return is_array($result) ? $result : [];
    }

    /**
     * 面板自身是否有新版（版本服务「面板维护 → panel」当前平台的已发布版本）。
     *
     * @return array<string,mixed> current / latest / hasUpdate / changelog / fileName / fileSize / url / platform / server / message
     */
    public function panelUpdate(): array
    {
        $result = $this->request('/host/v1/panel/update', [], true, 20, 0);

        return is_array($result) ? $result : [];
    }

    /**
     * 触发面板升级：面板会下载、替换二进制并重启，本调用立即返回提示文案。
     *
     * @return array<string,mixed>
     */
    public function panelUpgrade(): array
    {
        // 只发一次：升级会重启面板，重试会造成重复触发
        $result = $this->request('/host/v1/panel/upgrade', [], true, 30, 0);

        return is_array($result) ? $result : [];
    }

    /**
     * 环境组件（MySQL / PHP / Nginx / Redis）的当前版本与版本服务里的最新版本。
     *
     * @return array<string,mixed> items: [{key,label,current,latest,hasUpdate,fileName,fileSize,changelog,...}]
     */
    public function componentUpdates(): array
    {
        $result = $this->request('/host/v1/components/update', [], true, 30, 0);

        return is_array($result) ? $result : [];
    }

    /**
     * 按组件标识更新环境组件。面板内是同步执行（下载 → 解压 → 停服务 → 换目录 → 起服务），
     * 大包可能要几分钟，因此单独放大超时并且不重试（重试等于升级两次）。
     *
     * @return array<string,mixed> message
     */
    public function upgradeComponent(string $key): array
    {
        $result = $this->request('/host/v1/components/upgrade', ['key' => $key], true, 600, 0);

        return is_array($result) ? $result : [];
    }

    /** 返回两位编码数组（83=PHP 8.3） */
    public function phpVersions(): array
    {
        $result = $this->request('/host/v1/php/versions');
        if (!is_array($result)) {
            return [];
        }

        $versions = [];
        foreach ($result as $item) {
            if (is_array($item)) {
                $code = trim((string) ($item['version'] ?? ''));
                if ($code === '' || $code === '00') {
                    continue;
                }
                $versions[] = [
                    'version' => $code,
                    'name' => (string) ($item['name'] ?? 'php'),
                    'status' => (bool) ($item['status'] ?? true),
                ];
                continue;
            }
            $code = trim((string) $item);
            if ($code !== '' && $code !== '00') {
                $versions[] = ['version' => $code, 'name' => 'PHP ' . $code, 'status' => true];
            }
        }

        return $versions;
    }

    public function phpConfig(string $phpVersion): array
    {
        $result = $this->request('/host/v1/php/config', ['version' => $phpVersion]);

        return is_array($result) ? $result : [];
    }

    /** @return array<string, true>|null */
    public function installedSoftNames(): ?array
    {
        $result = $this->request('/host/v1/soft/installed');
        if (!is_array($result)) {
            return null;
        }

        $names = [];
        foreach ($result as $name) {
            $name = strtolower(trim((string) (is_array($name) ? ($name['name'] ?? '') : $name)));
            if ($name !== '') {
                $names[$name] = true;
            }
        }

        return $names;
    }

    public function serviceStatus(string $name): ?bool
    {
        try {
            return (bool) $this->request('/host/v1/service/status', ['name' => $name]);
        } catch (VhostApiException) {
            return null;
        }
    }

    public function startService(string $name): void
    {
        $this->request('/host/v1/service/start', ['name' => $name], true);
    }

    public function adminService(string $name, string $type): void
    {
        $this->request('/host/v1/service/admin', ['name' => $name, 'type' => $type], true);
    }

    // ══ 服务设置（host API v9）════════════════════════════════════════

    /**
     * 服务详情：版本、端口、二进制、配置文件、日志清单。
     *
     * @return array<string,mixed>
     */
    public function serviceDetail(string $name): array
    {
        $data = $this->request('/host/v1/service/detail', ['name' => $name]);

        return is_array($data) ? $data : [];
    }

    /**
     * 读取服务主配置文件。
     *
     * @return array{name:string,file:string,content:string,mtime?:string,size?:int}
     */
    public function serviceConfig(string $name): array
    {
        $data = $this->request('/host/v1/service/config', ['name' => $name]);

        return [
            'name' => (string) ($data['name'] ?? $name),
            'file' => (string) ($data['file'] ?? ''),
            'content' => (string) ($data['content'] ?? ''),
            'mtime' => (string) ($data['mtime'] ?? ''),
            'size' => (int) ($data['size'] ?? 0),
        ];
    }

    /**
     * 保存服务配置：面板先备份、再写入、再语法校验，失败自动回滚。
     *
     * @return array<string,mixed>
     */
    public function saveServiceConfig(string $name, string $content, bool $reload = false): array
    {
        $data = $this->request('/host/v1/service/config', [
            'name' => $name,
            'content' => $content,
            'reload' => $reload,
        ], true, 180);

        return is_array($data) ? $data : [];
    }

    /**
     * 读取服务日志尾部。
     *
     * @return array{name:string,type:string,label:string,file:string,content:string}
     */
    public function serviceLog(string $name, string $type = '', int $lines = 200): array
    {
        $data = $this->request('/host/v1/service/log', [
            'name' => $name,
            'type' => $type,
            'lines' => max(20, min(2000, $lines)),
        ]);

        return [
            'name' => (string) ($data['name'] ?? $name),
            'type' => (string) ($data['type'] ?? $type),
            'label' => (string) ($data['label'] ?? ''),
            'file' => (string) ($data['file'] ?? ''),
            'content' => (string) ($data['content'] ?? ''),
        ];
    }

    /**
     * 服务负载/运行指标。
     *
     * @return array<string,mixed>
     */
    public function serviceLoad(string $name): array
    {
        $data = $this->request('/host/v1/service/load', ['name' => $name]);

        return is_array($data) ? $data : [];
    }

    // ══ 服务参数与进阶运维（host API v10）══════════════════════════════

    /**
     * 服务可编辑参数表（含当前值）。
     *
     * @return array{name:string,file:string,items:array<int,array<string,mixed>>}
     */
    public function serviceParams(string $name): array
    {
        $data = $this->request('/host/v1/service/params', ['name' => $name]);

        return [
            'name' => (string) ($data['name'] ?? $name),
            'file' => (string) ($data['file'] ?? ''),
            'items' => is_array($data['items'] ?? null) ? $data['items'] : [],
        ];
    }

    /**
     * 保存服务参数（面板备份 → 写入 → 校验 → 失败回滚）。
     *
     * @param  array<string,string>  $values
     * @return array<string,mixed>
     */
    public function saveServiceParams(string $name, array $values, bool $reload = false): array
    {
        $data = $this->request('/host/v1/service/params', [
            'name' => $name,
            'values' => $values,
            'reload' => $reload,
        ], true, 180);

        return is_array($data) ? $data : [];
    }

    /**
     * 修改 MySQL / Redis 监听端口（面板会同步自身配置并重启服务）。
     *
     * @return array<string,mixed>
     */
    public function changeServicePort(string $name, int $port): array
    {
        $data = $this->request('/host/v1/service/port', [
            'name' => $name,
            'port' => $port,
        ], true, 180);

        return is_array($data) ? $data : [];
    }

    /**
     * 清空指定服务日志。
     *
     * @return array<string,mixed>
     */
    public function clearServiceLog(string $name, string $type = ''): array
    {
        $data = $this->request('/host/v1/service/log/clear', [
            'name' => $name,
            'type' => $type,
        ], true);

        return is_array($data) ? $data : [];
    }

    /** MySQL 二进制日志状态与列表 @return array<string,mixed> */
    public function mysqlBinlogs(): array
    {
        $data = $this->request('/host/v1/mysql/binlogs');

        return is_array($data) ? $data : [];
    }

    /** 清理当前时间之前的二进制日志 @return array<string,mixed> */
    public function purgeMysqlBinlogs(): array
    {
        $data = $this->request('/host/v1/mysql/binlogs/purge', [], true, 180);

        return is_array($data) ? $data : [];
    }

    /** 开关 MySQL 二进制日志（需重启 MySQL） @return array<string,mixed> */
    public function toggleMysqlBinlog(bool $enable): array
    {
        $data = $this->request('/host/v1/mysql/binlogs/toggle', ['enable' => $enable], true, 300);

        return is_array($data) ? $data : [];
    }

    /** MySQL 运行状态指标（QPS/TPS/收发字节/binlog 位点 + 调优指标） @return array<string,mixed> */
    public function mysqlStatus(): array
    {
        $data = $this->request('/host/v1/mysql/status');

        return is_array($data) ? $data : [];
    }

    /** 删除单个二进制日志（连同其之前的日志，PURGE TO 语义） @return array<string,mixed> */
    public function deleteMysqlBinlog(string $name): array
    {
        $data = $this->request('/host/v1/mysql/binlogs/delete', ['name' => $name], true, 180);

        return is_array($data) ? $data : [];
    }

    /** 服务配置历史备份列表（保存/改参数时自动生成的 .bak-时间戳） @return array<string,mixed> */
    public function serviceConfigBackups(string $service): array
    {
        $data = $this->request('/host/v1/service/config/backups', ['name' => $service]);

        return is_array($data) ? $data : [];
    }

    /** 从历史备份恢复服务配置（恢复前面板会再备份当前版本） @return array<string,mixed> */
    public function restoreServiceConfig(string $service, string $backup, bool $reload = false): array
    {
        $data = $this->request('/host/v1/service/config/restore', [
            'name' => $service,
            'backup' => $backup,
            'reload' => $reload,
        ], true, 300);

        return is_array($data) ? $data : [];
    }

    /** phpinfo 结构化信息（version / ini / extension_dir + 全文） @return array<string,mixed> */
    public function phpInfoStructured(): array
    {
        $data = $this->request('/host/v1/php/info');

        return is_array($data) ? $data : ['text' => ''];
    }

    /** PHP 扩展列表 @return array<string,mixed> */
    public function phpExtensions(): array
    {
        $data = $this->request('/host/v1/php/extensions');

        return is_array($data) ? $data : [];
    }

    /** 启用/停用 PHP 扩展（改写 php.ini 并重启 PHP） @return array<string,mixed> */
    public function togglePhpExtension(string $name, bool $enable): array
    {
        $data = $this->request('/host/v1/php/extensions', [
            'name' => $name,
            'enable' => $enable,
        ], true, 300);

        return is_array($data) ? $data : [];
    }

    /** PHP 会话目录统计 @return array<string,mixed> */
    public function phpSession(): array
    {
        $data = $this->request('/host/v1/php/session');

        return is_array($data) ? $data : [];
    }

    /** 清理过期 PHP 会话文件 @return array<string,mixed> */
    public function clearPhpSession(int $maxAge = 0): array
    {
        $data = $this->request('/host/v1/php/session/clear', ['max_age' => $maxAge], true, 180);

        return is_array($data) ? $data : [];
    }

    /** phpinfo 文本 */
    public function phpInfo(): string
    {
        $data = $this->request('/host/v1/php/info');

        return (string) (is_array($data) ? ($data['text'] ?? '') : $data);
    }

    /** 当前禁用函数列表 */
    public function phpDisableFunctions(): string
    {
        $data = $this->request('/host/v1/php/disable-functions');

        return (string) (is_array($data) ? ($data['list'] ?? '') : '');
    }

    /** 保存禁用函数 @return array<string,mixed> */
    public function savePhpDisableFunctions(string $list, bool $reload = false): array
    {
        $data = $this->request('/host/v1/php/disable-functions', [
            'list' => $list,
            'reload' => $reload,
        ], true, 180);

        return is_array($data) ? $data : [];
    }

    /** Nginx 连接统计状态 @return array<string,mixed> */
    public function nginxStatus(): array
    {
        $data = $this->request('/host/v1/nginx/status');

        return is_array($data) ? $data : [];
    }

    /** 开启/关闭 Nginx 连接统计 @return array<string,mixed> */
    public function setNginxStatus(bool $enable): array
    {
        $data = $this->request('/host/v1/nginx/status', ['enable' => $enable], true, 120);

        return is_array($data) ? $data : [];
    }

    /** PHP-FPM 状态（仅 Linux 面板） @return array<string,mixed> */
    public function fpmStatus(): array
    {
        $data = $this->request('/host/v1/php/fpm-status');

        return is_array($data) ? $data : [];
    }

    /** MySQL 数据目录信息 @return array<string,mixed> */
    public function mysqlDataDir(): array
    {
        $data = $this->request('/host/v1/mysql/datadir');

        return is_array($data) ? $data : [];
    }

    /**
     * 迁移 MySQL 数据目录（停服复制，耗时可能很长）
     *
     * @return array<string,mixed>
     */
    public function migrateMysqlDataDir(string $path): array
    {
        $data = $this->request('/host/v1/mysql/datadir', [
            'path' => $path,
            'confirm' => 'MIGRATE',
        ], true, 1800);

        return is_array($data) ? $data : [];
    }

    /** MySQL 内存保护状态 @return array<string,mixed> */
    public function mysqlMemGuard(): array
    {
        $data = $this->request('/host/v1/mysql/mem-guard');

        return is_array($data) ? $data : [];
    }

    /** 开启/关闭 MySQL 内存保护 @return array<string,mixed> */
    public function setMysqlMemGuard(bool $enable): array
    {
        $data = $this->request('/host/v1/mysql/mem-guard', ['enable' => $enable], true, 120);

        return is_array($data) ? $data : [];
    }

    /** 安装预编译 PHP 扩展包（url 指向 dll/so 或 zip/tar.gz） @return array<string,mixed> */
    public function installPhpExtension(string $name, string $url): array
    {
        $data = $this->request('/host/v1/php/extensions/install', [
            'name' => $name,
            'url' => $url,
        ], true, 600);

        return is_array($data) ? $data : [];
    }

    public function sitesPath(): ?string
    {
        $path = $this->request('/host/v1/sites-path');

        return is_string($path) && $path !== '' ? $path : null;
    }

    public function phpCliPath(string $phpVersion): string
    {
        $path = $this->request('/host/v1/php/cli-path', ['version' => $phpVersion]);

        return is_string($path) ? $path : '';
    }

    // ══ 站点生命周期 ══════════════════════════════════════════════════

    public function addSite(string $domain, string $path, string $phpVersion, string $ps = ''): int
    {
        $result = $this->request('/host/v1/site/add', [
            'domain' => $domain,
            'path' => $path,
            'php_version' => $phpVersion,
            'ps' => $ps,
        ], true);

        $siteId = (int) (is_array($result) ? ($result['siteId'] ?? 0) : 0);
        if ($siteId <= 0) {
            throw new VhostApiException('站点创建失败：CmsProPC 未返回站点 ID', 'AddSite', ['domain' => $domain]);
        }

        return $siteId;
    }

    /**
     * 删除站点。
     *
     * @param bool $deleteDir 是否同时删除站点目录（面板 delete_dir）
     * @return array<string,mixed> 面板返回的 data（可能含 dir_removed / dir）
     */
    public function deleteSite(int $btSiteId, string $domain, bool $deleteDir = false): array
    {
        $data = $this->request('/host/v1/site/delete', [
            'siteid' => $btSiteId,
            'domain' => $domain,
            'delete_dir' => $deleteDir,
        ], true);

        return is_array($data) ? $data : [];
    }

    public function startSite(int $btSiteId, string $domain): void
    {
        $this->request('/host/v1/site/start', ['siteid' => $btSiteId], true);
    }

    public function stopSite(int $btSiteId, string $domain): void
    {
        $this->request('/host/v1/site/stop', ['siteid' => $btSiteId], true);
    }

    public function restartSite(int $btSiteId, string $domain): void
    {
        $this->stopSite($btSiteId, $domain);
        $this->startSite($btSiteId, $domain);
    }

    public function publishStopPage(string $html): void
    {
        $this->request('/host/v1/site/stop-page', ['html' => $html], true);
    }

    public function setSitePhpVersion(int $btSiteId, string $phpVersion): void
    {
        $this->request('/host/v1/site/php-version', ['siteid' => $btSiteId, 'version' => $phpVersion], true);
    }

    public function siteRunPath(int $btSiteId): string
    {
        $info = $this->request('/host/v1/site/info', ['siteid' => $btSiteId]);

        return is_array($info) ? (string) ($info['runPath'] ?? '') : '';
    }

    public function setSiteRunPath(int $btSiteId, string $runPath): void
    {
        $this->request('/host/v1/site/run-path', ['siteid' => $btSiteId, 'path' => $runPath], true);
    }

    public function setSiteRewrite(int $btSiteId, string $domain, string $rule): void
    {
        $this->request('/host/v1/site/rewrite', ['siteid' => $btSiteId, 'domain' => $domain, 'rule' => $rule], true);
    }

    public function siteRewrite(int $btSiteId, string $domain): string
    {
        $content = $this->request('/host/v1/site/rewrite', ['siteid' => $btSiteId, 'domain' => $domain]);

        return is_string($content) ? $content : '';
    }

    public function findSite(string $domain): ?array
    {
        $row = $this->request('/host/v1/site/find', ['domain' => $domain]);

        return is_array($row) && $row !== [] ? self::normalizeSiteRow($row) : null;
    }

    /** @return array<int, array<string, mixed>> */
    public function sites(): array
    {
        $rows = $this->request('/host/v1/site/list');
        if (! is_array($rows)) {
            return [];
        }

        $normalized = [];
        foreach ($rows as $row) {
            if (is_array($row)) {
                $normalized[] = self::normalizeSiteRow($row);
            }
        }

        return $normalized;
    }

    /**
     * 站点行字段归一：两套面板返回的键名不同，统一成 Windows 面板口径。
     *
     * - Windows：`status` 为 int(1/0)、`php_version`、`run_path`
     * - Linux：`status` 为字符串（"1"/"0"）、`php`、`runPath`，另含 `domains` / `siteName`
     *
     * 不归一会导致 Linux 节点上列表状态恒为「已停止」、PHP 版本与运行目录列空白。
     *
     * @param array<string,mixed> $row
     * @return array<string,mixed>
     */
    public static function normalizeSiteRow(array $row): array
    {
        if (array_key_exists('status', $row)) {
            $value = $row['status'];
            $row['status'] = ($value === true || $value === 1 || (string) $value === '1') ? 1 : 0;
        } elseif (array_key_exists('stopped', $row)) {
            // Linux 内部字段：stopped=true 表示已停止
            $row['status'] = empty($row['stopped']) ? 1 : 0;
        } else {
            $row['status'] = 0;
        }

        if (trim((string) ($row['php_version'] ?? '')) === '') {
            $row['php_version'] = (string) ($row['php'] ?? '');
        }

        if (trim((string) ($row['run_path'] ?? '')) === '') {
            $row['run_path'] = (string) ($row['runPath'] ?? '');
        }

        if ((string) ($row['name'] ?? '') === '') {
            $row['name'] = (string) ($row['siteName'] ?? '');
        }

        return $row;
    }

    public function siteBackup(int $btSiteId): void
    {
        $this->request('/host/v1/site/backup', ['siteid' => $btSiteId], true);
    }

    public function latestSiteBackup(int $btSiteId): ?array
    {
        $row = $this->request('/host/v1/backup/latest', ['type' => 0, 'pid' => $btSiteId]);

        return is_array($row) && $row !== [] ? $row : null;
    }

    public function latestDatabaseBackup(int $recordId): ?array
    {
        $row = $this->request('/host/v1/backup/latest', ['type' => 1, 'pid' => $recordId]);

        return is_array($row) && $row !== [] ? $row : null;
    }

    // ══ 域名 / SSL / 子目录 ═══════════════════════════════════════════

    public function siteDomains(int $btSiteId): array
    {
        $rows = $this->request('/host/v1/site/domains', ['siteid' => $btSiteId]);

        return is_array($rows) ? $rows : [];
    }

    public function addSiteDomain(int $btSiteId, string $siteName, string $domain): void
    {
        $this->request('/host/v1/site/domain/add', ['siteid' => $btSiteId, 'domain' => $domain], true);
    }

    public function deleteSiteDomain(int $btSiteId, string $siteName, string $domain): void
    {
        $this->request('/host/v1/site/domain/delete', ['siteid' => $btSiteId, 'domain' => $domain], true);
    }

    public function siteSsl(int $btSiteId, string $siteName): array
    {
        $row = $this->request('/host/v1/site/ssl', ['siteid' => $btSiteId, 'name' => $siteName]);

        return is_array($row) ? $row : ['status' => false, 'key' => '', 'cert' => ''];
    }

    public function setSiteSsl(int $btSiteId, string $siteName, string $key, string $csr): void
    {
        $this->request('/host/v1/site/ssl', ['siteid' => $btSiteId, 'key' => $key, 'cert' => $csr], true);
    }

    public function siteDirBindings(int $btSiteId): array
    {
        $row = $this->request('/host/v1/site/dir-bindings', ['siteid' => $btSiteId]);

        return is_array($row) ? $row : ['binding' => [], 'dirs' => [], 'run_path' => '/'];
    }

    public function addDirBinding(int $btSiteId, string $domain, string $dir): void
    {
        $this->request('/host/v1/site/dir-binding/add', [
            'siteid' => $btSiteId, 'domain' => $domain, 'dir' => $dir,
        ], true);
    }

    public function deleteDirBinding(int $btSiteId, string $domain, string $dir): void
    {
        $this->request('/host/v1/site/dir-binding/delete', [
            'siteid' => $btSiteId, 'domain' => $domain, 'dir' => $dir,
        ], true);
    }

    public function siteConfig(int $btSiteId, string $domain): string
    {
        $content = $this->request('/host/v1/site/config', ['siteid' => $btSiteId, 'domain' => $domain]);

        return is_string($content) ? $content : '';
    }

    public function saveSiteConfig(int $btSiteId, string $domain, string $content): void
    {
        $this->request('/host/v1/site/config', [
            'siteid' => $btSiteId, 'domain' => $domain, 'content' => $content,
        ], true);
    }

    // ══ 1.1.2 站点设置聚合 / 证书库 / 日志（面板 host API v8）═══════════

    /**
     * 站点设置聚合读取：域名端口、默认文档、限流、防盗链、HTTPS、防跨站、日志、
     * 运行目录与子目录绑定。
     *
     * @return array<string,mixed>
     */
    public function siteSettings(int $btSiteId): array
    {
        $row = $this->request('/host/v1/site/settings', ['siteid' => $btSiteId]);

        return is_array($row) ? $row : [];
    }

    /**
     * 聚合保存站点设置。payload 只需带要改的键：
     * domains / defaultDocs / limit / hotlink / forceHttps / openBasedir /
     * accessLog / runPath / path。
     *
     * @param array<string,mixed> $payload
     */
    public function saveSiteSettings(int $btSiteId, array $payload): void
    {
        $payload['siteid'] = $btSiteId;
        $this->request('/host/v1/site/settings', $payload, true, 60);
    }

    /** 更新子目录绑定的端口与独立伪静态 */
    public function updateDirBinding(int $btSiteId, string $domain, string $dir, int $port, string $rewrite): void
    {
        $this->request('/host/v1/site/dir-binding/update', [
            'siteid' => $btSiteId,
            'domain' => $domain,
            'dir' => $dir,
            'port' => $port,
            'rewrite' => $rewrite,
        ], true);
    }

    /** 全局证书库列表（只含元信息，不含私钥） */
    public function siteCerts(): array
    {
        $rows = $this->request('/host/v1/certs');

        return is_array($rows) ? $rows : [];
    }

    /**
     * 保存证书到证书库（粘贴 PEM），返回带解析元信息的记录。
     *
     * @param array<string,mixed> $payload id/name/brand/domains/cert/key
     * @return array<string,mixed>
     */
    public function saveSiteCert(array $payload): array
    {
        $row = $this->request('/host/v1/cert/save', $payload, true);

        return is_array($row) ? $row : [];
    }

    public function deleteSiteCert(int $certId): void
    {
        $this->request('/host/v1/cert/delete', ['id' => $certId], true);
    }

    /** 把证书库中的证书部署到站点并启用 443 */
    public function deploySiteCert(int $btSiteId, int $certId): void
    {
        $this->request('/host/v1/site/cert/deploy', [
            'siteid' => $btSiteId, 'certid' => $certId,
        ], true, 60);
    }

    /** 关闭站点 SSL（移除 443 与强制跳转，保留证书库） */
    public function disableSiteSsl(int $btSiteId): void
    {
        $this->request('/host/v1/site/ssl/disable', ['siteid' => $btSiteId], true);
    }

    /**
     * 站点日志尾部：type=access|error，tail 为行数（面板上限 2000）。
     *
     * @return array{path:string,lines:array<int,string>,error?:string}
     */
    public function siteLogs(int $btSiteId, string $type = 'access', int $tail = 200): array
    {
        $row = $this->request('/host/v1/site/logs', [
            'siteid' => $btSiteId, 'type' => $type, 'tail' => $tail,
        ]);

        return is_array($row) ? $row : ['path' => '', 'lines' => []];
    }

    /** 下载证书库文件：type=cert|key */
    public function downloadCert(int $certId, string $type = 'cert'): array
    {
        return $this->downloadRaw('/host/v1/cert/download', ['id' => $certId, 'type' => $type]);
    }

    /** 下载站点日志文件 */
    public function downloadSiteLog(int $btSiteId, string $type = 'access'): array
    {
        return $this->downloadRaw('/host/v1/site/logs/download', [
            'siteid' => $btSiteId, 'type' => $type,
        ]);
    }

    /**
     * 面板文件流接口（证书/日志下载）：不走 {ok,data} 信封，直接回二进制。
     *
     * @param array<string,mixed> $params
     * @return array{filename:string,body:string,content_type:string}
     */
    private function downloadRaw(string $path, array $params = [], ?int $timeout = null): array
    {
        $url = $this->baseUrl . $path;
        $response = Http::timeout($timeout ?? $this->timeout)
            ->withHeaders(['X-Api-Key' => $this->apiKey])
            ->withoutVerifying()
            ->get($url, $params);

        if (! $response->successful()) {
            throw new VhostApiException(
                'CmsProPC API HTTP ' . $response->status() . '：' . mb_substr($response->body(), 0, 200),
                $path
            );
        }

        $filename = 'download';
        $disposition = (string) $response->header('Content-Disposition');
        if ($disposition !== '' && preg_match('/filename="?([^";]+)"?/i', $disposition, $m) === 1) {
            $filename = trim($m[1]);
        }

        return [
            'filename' => $filename,
            'body' => $response->body(),
            'content_type' => (string) $response->header('Content-Type'),
        ];
    }

    // ══ 数据库 ════════════════════════════════════════════════════════

    public function addDatabase(
        string $name,
        string $user,
        string $password,
        int $sid = 0,
        int $pid = 0,
        string $ps = 'CmsPro SaaS'
    ): void {
        $this->request('/host/v1/database/add', [
            'name' => $name,
            'user' => $user,
            'password' => $password,
            'sid' => $sid,
            'pid' => $pid,
            'ps' => $ps,
        ], true);
    }

    public function findDatabase(string $name): ?array
    {
        $row = $this->request('/host/v1/database/find', ['name' => $name]);

        return is_array($row) && $row !== [] ? $row : null;
    }

    /**
     * 站点关联的数据库（面板 api_version >= 3）。
     *
     * 站点没有库时面板返回 data:null，这里一并归为 null。
     *
     * @return array<string,mixed>|null
     */
    public function siteDatabase(int $btSiteId): ?array
    {
        if ($btSiteId <= 0) {
            return null;
        }

        $row = $this->request('/host/v1/site/database', ['siteid' => $btSiteId]);

        return is_array($row) && $row !== [] ? $row : null;
    }

    /**
     * 重设站点数据库密码（面板 api_version >= 3）。
     *
     * 不传密码或传 generate=true 时由面板生成 16 位强密码，返回体里带新密码，
     * 本应用据此更新本地凭据表。旧面板（没有该接口）会抛 VhostApiException，
     * 由调用方回落到 database/password。
     *
     * @return array<string,mixed>
     */
    public function resetSiteDatabasePassword(int $btSiteId, ?string $password = null, bool $syncEnv = false): array
    {
        $payload = ['siteid' => $btSiteId, 'sync_env' => $syncEnv];
        if ($password !== null && trim($password) !== '') {
            $payload['password'] = $password;
        } else {
            $payload['generate'] = true;
        }

        $json = $this->requestEnvelope('/host/v1/site/database', $payload, true);
        $data = is_array($json['data'] ?? null) ? $json['data'] : [];
        // 面板把改密结果放在顶层：合并进 data 便于调用方统一读取
        foreach (['password_changed', 'env_synced', 'warning'] as $key) {
            if (array_key_exists($key, $json) && ! array_key_exists($key, $data)) {
                $data[$key] = $json[$key];
            }
        }

        return $data;
    }

    /** 面板接口版本（ping 里的 api_version；取不到返回 0）。 */
    public function apiVersion(): int
    {
        try {
            $info = $this->ping();
        } catch (VhostApiException) {
            return 0;
        }

        return (int) ($info['api_version'] ?? 0);
    }

    public function setDatabasePassword(int $recordId, string $name, string $user, string $password): void
    {
        $this->request('/host/v1/database/password', [
            'id' => $recordId, 'name' => $name, 'username' => $user, 'password' => $password,
        ], true);
    }

    /**
     * 数据库列表（面板 api_version >= 3 提供 database/list）。
     *
     * @return array{items: array<int,array<string,mixed>>, total: int}
     */
    public function databases(int $siteId = 0, string $keyword = '', int $page = 1, int $perPage = 20): array
    {
        $row = $this->request('/host/v1/database/list', [
            'siteid' => $siteId,
            'keyword' => $keyword,
            'page' => $page,
            'per_page' => $perPage,
        ]);

        $items = is_array($row) && is_array($row['items'] ?? null) ? $row['items'] : [];
        $clean = [];
        foreach ($items as $item) {
            if (is_array($item)) {
                $clean[] = $item;
            }
        }

        return [
            'items' => $clean,
            'total' => (int) ($row['total'] ?? count($clean)),
        ];
    }

    /**
     * 按记录 ID 重设数据库密码（面板 api_version >= 3）。
     *
     * 不传密码时由面板生成 16 位强密码；返回体里带新密码，以及 env_synced / warning。
     *
     * @return array<string,mixed>
     */
    public function resetDatabasePassword(int $recordId, ?string $password = null, bool $syncEnv = false): array
    {
        $payload = ['id' => $recordId, 'sync_env' => $syncEnv];
        if ($password !== null && trim($password) !== '') {
            $payload['password'] = $password;
        } else {
            $payload['generate'] = true;
        }

        $json = $this->requestEnvelope('/host/v1/database/password', $payload, true);
        $data = is_array($json['data'] ?? null) ? $json['data'] : [];

        // 面板把改密结果放在响应顶层，合并进 data 便于调用方统一读取
        foreach (['password_changed', 'env_synced', 'warning'] as $key) {
            if (array_key_exists($key, $json) && ! array_key_exists($key, $data)) {
                $data[$key] = $json[$key];
            }
        }

        return $data;
    }

    public function deleteDatabase(int $recordId, int $sid, string $name, string $user): void
    {
        $this->request('/host/v1/database/delete', ['id' => $recordId], true);
    }

    /**
     * 立即备份数据库（面板 mysqldump 到面板备份目录）。
     *
     * @return array<string,mixed> 备份记录（id / name / size / db）
     */
    public function backupDatabase(int $recordId): array
    {
        $data = $this->request('/host/v1/database/backup', ['id' => $recordId], true, 900);

        return is_array($data) ? $data : [];
    }

    /**
     * 备份列表（recordId=0 时返回全部数据库备份）。
     *
     * @return array{items:array<int,array<string,mixed>>,dir:string}
     */
    public function databaseBackups(int $recordId = 0): array
    {
        $data = $this->request('/host/v1/database/backups', ['id' => $recordId]);

        return [
            'items' => is_array($data['items'] ?? null) ? array_values($data['items']) : [],
            'dir' => (string) ($data['dir'] ?? ''),
        ];
    }

    /**
     * 下载备份文件（二进制流）。
     *
     * @return array{filename:string,body:string,content_type:string}
     */
    public function downloadDatabaseBackup(int $backupId, ?int $timeout = null): array
    {
        return $this->downloadRaw('/host/v1/database/backup/download', ['id' => $backupId], $timeout ?? 900);
    }

    public function deleteDatabaseBackup(int $backupId): void
    {
        $this->request('/host/v1/database/backup/delete', ['id' => $backupId], true);
    }

    /**
     * 用已有备份恢复数据库（面板 mysql 客户端读备份文件）。
     *
     * @return array<string,mixed>
     */
    public function restoreDatabaseBackup(int $backupId): array
    {
        $data = $this->request('/host/v1/database/backup/restore', ['id' => $backupId], true, 1800, 0);

        return is_array($data) ? $data : [];
    }

    /**
     * 导入本地 SQL 文件到指定数据库（multipart，面板直接喂给 mysql 客户端）。
     *
     * @return array<string,mixed>
     */
    public function importDatabase(int $recordId, string $localPath): array
    {
        if (! is_file($localPath)) {
            throw new VhostApiException('待导入的 SQL 文件不存在：' . $localPath, 'ImportDatabase');
        }
        $url = $this->baseUrl . '/host/v1/database/import?id=' . $recordId;
        $filename = basename($localPath);
        $handle = @fopen($localPath, 'rb');
        if ($handle === false) {
            throw new VhostApiException('无法打开待导入的 SQL 文件：' . $localPath, 'ImportDatabase');
        }

        try {
            // 用文件句柄而不是 file_get_contents：100MB 的 SQL 全读进 PHP 内存，
            // 再叠加 multipart 组包，很容易触发 memory_limit。
            $response = Http::timeout(1800)
                ->withHeaders(['X-Api-Key' => $this->apiKey, 'Accept' => 'application/json'])
                ->withoutVerifying()
                ->attach('sql', $handle, $filename)
                ->post($url);
        } catch (VhostApiException $e) {
            throw $e;
        } catch (Throwable $e) {
            // 导入是写操作：HTTP 超时可能代表“已经导入完成”，不自动重跑。
            throw new VhostApiException('SQL 导入失败：' . $e->getMessage(), 'ImportDatabase');
        } finally {
            if (is_resource($handle)) {
                fclose($handle);
            }
        }

        if (! $response->successful()) {
            throw new VhostApiException('导入失败：HTTP ' . $response->status(), 'ImportDatabase');
        }
        $json = $response->json();
        if (! is_array($json)) {
            throw new VhostApiException('导入返回格式异常', 'ImportDatabase');
        }
        if (empty($json['ok'])) {
            throw new VhostApiException((string) ($json['message'] ?? '导入失败'), 'ImportDatabase');
        }

        return is_array($json['data'] ?? null) ? $json['data'] : [];
    }

    /**
     * 新建数据库（面板 database/add，siteid 指向站点时同时建立关联）。
     *
     * @return array<string,mixed> 面板回读的数据库记录（含明文密码）
     */
    public function createDatabase(
        string $name,
        string $user,
        string $password,
        int $siteId = 0,
        string $ps = '',
        string $charset = 'utf8mb4'
    ): array {
        $row = $this->request('/host/v1/database/add', [
            'name' => $name,
            'user' => $user,
            'password' => $password,
            'siteid' => $siteId,
            'sid' => $siteId,
            'pid' => 0,
            'ps' => $ps,
            'charset' => $charset,
        ], true);

        return is_array($row) ? $row : [];
    }

    /**
     * 读取 MySQL root 账号信息（账号 / 主机 / 端口 / 明文密码）。
     *
     * 依赖面板 host API 的 database/root 能力（api_version >= 4）。
     */
    public function databaseRoot(): array
    {
        $row = $this->request('/host/v1/database/root');

        return is_array($row) ? $row : [];
    }

    /**
     * 重设 MySQL root 密码；面板负责同步站点 .env 与自身配置。
     *
     * @return array<string,mixed> 整包响应（含顶层 password_changed / env_synced / warning）
     */
    public function resetDatabaseRootPassword(string $password, bool $syncEnv = true): array
    {
        return $this->requestEnvelope('/host/v1/database/root', [
            'password' => $password,
            'sync_env' => $syncEnv,
        ], true);
    }

    /** Redis 运行时信息（面板 redis/info；未开放时抛异常由控制器降级） */
    public function redisInfo(): array
    {
        $row = $this->request('/host/v1/redis/info');

        return is_array($row) ? $row : [];
    }

    /**
     * 浏览指定 db 的键（面板未实现时由调用方捕获异常并降级）。
     *
     * @return array{items:array,total:int}
     */
    public function redisKeys(int $db, string $keyword, int $page, int $perPage): array
    {
        $data = $this->request('/host/v1/redis/keys', [
            'db' => $db,
            'keyword' => $keyword,
            'page' => $page,
            'per_page' => $perPage,
        ]);

        if (!is_array($data)) {
            return ['items' => [], 'total' => 0];
        }

        $items = $data['items'] ?? $data['list'] ?? $data['data'] ?? [];
        $total = (int) ($data['total'] ?? $data['count'] ?? count($items));

        return ['items' => is_array($items) ? $items : [], 'total' => $total];
    }

    public function deleteRedisKey(int $db, string $key): void
    {
        $this->request('/host/v1/redis/key/delete', ['db' => $db, 'key' => $key], true);
    }

    public function updateRedisKey(int $db, string $key, string $value): array
    {
        $data = $this->request('/host/v1/redis/key/update', [
            'db' => $db,
            'key' => $key,
            'value' => $value,
        ], true);

        return is_array($data) ? $data : [];
    }

    // ══ 文件 ══════════════════════════════════════════════════════════

    public function createDir(string $path): void
    {
        $this->request('/host/v1/files/create-dir', ['path' => $path], true);
    }

    public function deleteDir(string $path): void
    {
        $this->request('/host/v1/files/delete-dir', ['path' => $path], true);
    }

    public function deleteFile(string $path): void
    {
        $this->request('/host/v1/files/delete-file', ['path' => $path], true);
    }

    public function copyFile(string $source, string $target): void
    {
        $this->request('/host/v1/files/copy', ['source' => $source, 'target' => $target], true);
    }

    public function readFile(string $path): string
    {
        $content = $this->request('/host/v1/files/read', ['path' => $path]);

        return is_string($content) ? $content : '';
    }

    public function saveFile(string $path, string $content): void
    {
        $this->request('/host/v1/files/save', ['path' => $path, 'content' => $content], true);
    }

    /**
     * 列出目录内容。
     *
     * Windows 面板返回 `{path, items:[...]}`，Linux 面板直接返回条目数组，
     * 这里统一成条目数组，避免调用方各自判断两套结构。
     *
     * @return array<int,array<string,mixed>>
     */
    public function fileList(string $path): array
    {
        $rows = $this->request('/host/v1/files/list', ['path' => $path]);
        if (! is_array($rows)) {
            return [];
        }

        $items = isset($rows['items']) && is_array($rows['items']) ? $rows['items'] : $rows;

        $normalized = [];
        foreach ($items as $item) {
            if (is_array($item)) {
                $normalized[] = $item;
            }
        }

        return $normalized;
    }

    public function uploadFile(string $dir, string $localPath, ?string $filename = null): void
    {
        if (!is_file($localPath)) {
            throw new VhostApiException('待上传文件不存在：' . $localPath, 'UploadFile');
        }
        $filename = $filename ?: basename($localPath);
        $url = $this->baseUrl . '/host/v1/files/upload';
        $lastError = '未知错误';

        // 上传是写操作：超时可能已经落盘，重试会覆盖用户刚写入的同名文件。
        for ($attempt = 0; $attempt <= 0; $attempt++) {
            try {
                $response = Http::timeout($this->timeout)
                    ->withHeaders(['X-Api-Key' => $this->apiKey, 'Accept' => 'application/json'])
                    ->withoutVerifying()
                    ->attach('blob', (string) file_get_contents($localPath), $filename)
                    ->post($url, ['path' => $dir, 'filename' => $filename]);
                if (!$response->successful()) {
                    throw new VhostApiException('上传失败：HTTP ' . $response->status(), 'UploadFile');
                }
                $json = $response->json();
                if (!is_array($json) || empty($json['ok'])) {
                    throw new VhostApiException((string) (is_array($json) ? ($json['message'] ?? '上传失败') : '上传失败'), 'UploadFile');
                }

                return;
            } catch (VhostApiException $e) {
                throw $e;
            } catch (Throwable $e) {
                $lastError = $e->getMessage();
            }
        }

        throw new VhostApiException('文件上传失败：' . $lastError, 'UploadFile');
    }

    public function unzip(array $files, string $targetDir, string $coding = 'utf-8', string $type = 'zip'): void
    {
        $this->request('/host/v1/files/unzip', [
            'files' => $files, 'target_dir' => $targetDir, 'coding' => $coding, 'type' => $type,
        ], true);
    }

    public function downloadToFile(string $remotePath, string $localPath): void
    {
        $url = $this->baseUrl . '/host/v1/files/download';
        $lastError = '未知错误';

        for ($attempt = 0; $attempt <= $this->retry; $attempt++) {
            try {
                $response = Http::timeout($this->timeout)
                    ->withHeaders(['X-Api-Key' => $this->apiKey])
                    ->withoutVerifying()
                    ->get($url, ['path' => $remotePath]);
                if (!$response->successful()) {
                    throw new VhostApiException('下载失败：HTTP ' . $response->status(), 'DownloadFile');
                }
                $dir = dirname($localPath);
                if (!is_dir($dir)) {
                    mkdir($dir, 0755, true);
                }
                if (file_put_contents($localPath, $response->body()) === false) {
                    throw new VhostApiException('写入本地文件失败：' . $localPath, 'DownloadFile');
                }

                return;
            } catch (VhostApiException $e) {
                throw $e;
            } catch (Throwable $e) {
                $lastError = $e->getMessage();
            }
        }

        throw new VhostApiException('文件下载失败：' . $lastError, 'DownloadFile');
    }

    // ══ 计划任务 / 数据查询 ═══════════════════════════════════════════

    public function addCrontab(array $options): int
    {
        $result = $this->request('/host/v1/crontab/add', [
            'name' => (string) ($options['name'] ?? ''),
            'stype' => (string) ($options['stype'] ?? $options['sType'] ?? 'toShell'),
            'sbody' => (string) ($options['sbody'] ?? $options['sBody'] ?? ''),
            'type' => (string) ($options['type'] ?? 'day'),
            'hour' => (string) ($options['hour'] ?? '0'),
            'minute' => (string) ($options['minute'] ?? '0'),
            'where1' => (string) ($options['where1'] ?? ''),
        ], true);

        return (int) (is_array($result) ? ($result['id'] ?? $result['crontabId'] ?? 0) : 0);
    }

    public function delCrontab(int $crontabId): void
    {
        $this->request('/host/v1/crontab/delete', ['id' => $crontabId], true);
    }

    public function executeCrontabScript(int $crontabId): void
    {
        $this->request('/host/v1/crontab/execute', ['id' => $crontabId], true);
    }

    public function crontabLogs(int $crontabId): string
    {
        $content = $this->request('/host/v1/crontab/logs', ['id' => $crontabId]);

        return is_string($content) ? $content : '';
    }

    public function queryTable(string $table, string $search = '', int $limit = 100): array
    {
        $rows = $this->request('/host/v1/query-table', [
            'table' => $table, 'search' => $search, 'limit' => $limit,
        ]);

        return is_array($rows) ? $rows : [];
    }
}
