# CmsPro 虚拟主机应用 · 特性清单

> 应用版本：1.17.4（应用 ID：`cmspro.vhost`）

## 应用定位

轻量桥接应用，仅一张站点数据库凭据表（`app_cmspro_vhost_site_databases`，密码加密，面板 api_version ≥ 3 后降级为展示缓存），提供独立的「站点管理」与「应用设置」后台页面。把 CmsProPC 控制面板（Windows / Linux 常驻服务，默认 `127.0.0.1:9502`）开放的 `/host/v1/*` 接口封装成统一客户端，并向 `CmsproSaas` 注册面板驱动，使 Saas 可以像调度宝塔面板一样调度 CmsProPC 节点。

## 覆盖的框架特性

| 框架特性 | 本应用实现位置 | 说明 |
| --- | --- | --- |
| manifest 声明 | `manifest.json` | `id=cmspro.vhost`；声明「站点管理」「应用设置」两个独立菜单、两组配置与四项权限 |
| 站点管理 | `Controllers/Admin/SiteController.php`、`Views/Admin/sites/index.blade.php` | 实时读取 CmsProPC 站点列表，支持搜索、分页、启停与删除；危险操作二次确认 |
| 密钥加密 | `Services/VhostConnectionService.php` | 接口密钥落库 `Crypt::encryptString`、读取解密，明文仅在设置页回显 |
| 应用图标 | `icon.svg` | 120×120 精致 SVG（渐变底板 + 服务器机架 + 站点窗口），无外部资源 |
| ServiceProvider | `ServiceProvider.php` | `register()` 注册能力/客户端容器绑定；`boot()` 注册后台路由与视图命名空间 |
| 后台设置页 | `Views/Admin/settings/index.blade.php` | 连接设置 / 调用设置双 Tab（Layui 栅格 + 标签防折行），字段说明由名称右侧提示图标承载，保存栏固定底部 |
| 配置组三向同步 | `Install.php` | `seedDefaultConfigs()` 以 manifest 为基准同步，已存在项保留用户 value；卸载可逆转义清理 |
| 权限体系 | `manifest.json` + `SettingController` | `cmspro.vhost.setting.view/edit`，后端逐接口校验，前端 `data-permission` 仅做体验优化 |
| 配置隔离 | `Config/vhost.php` | 通过 `apps.cmspro.vhost` 读取默认参数；用户设置落 `config_items`，前缀 `app_cmspro_vhost_` |
| 命名空间隔离 | `App\Apps\CmsproVhost\` | 控制器、服务、异常、中间件、测试全部位于应用目录内 |
| 单向依赖 | `Services/VhostApiException.php` | Saas 存在时继承其异常类型以兼容上层 `catch`，不存在时降级为 `RuntimeException`，不反向依赖框架 |
| 应用测试 | `Tests/` | 能力单测 + 设置接口回归，不依赖真实网络 |
| 打包排除 | `.exportignore` | 排除 `Tests/`、`.git/`，保留 `doc/` 与 `icon.svg` |

## 能力面

`Services/VhostApiClient.php` 实现与 `BtPanelClient` 一致的能力面，共 55 个公开方法，覆盖：

- **系统**：`ping`、`phpVersions`、`phpConfig`（CmsProPC Linux 面板返回 `modules`/`phpinfo.modules`，供 SaaS 体检判定 fileinfo 等动态扩展）、`phpCliPath`、`sitesPath`、`installedSoftNames`、`serviceStatus`、`startService`、`adminService`
- **站点生命周期**：`addSite`、`findSite`、`sites`、`deleteSite`、`startSite`、`stopSite`、`restartSite`、`publishStopPage`、`setSitePhpVersion`、`siteRunPath` / `setSiteRunPath`、`siteRewrite` / `setSiteRewrite`、`siteConfig` / `saveSiteConfig`
- **域名 / SSL / 子目录**：`siteDomains`、`addSiteDomain`、`deleteSiteDomain`、`siteSsl` / `setSiteSsl`、`siteDirBindings`、`addDirBinding`、`deleteDirBinding`
- **备份**：`siteBackup`、`latestSiteBackup`、`latestDatabaseBackup`、`backupDatabase`
- **数据库**：`addDatabase`、`findDatabase`、`siteDatabase`（站点关联库，面板 api_version ≥ 3）、`resetSiteDatabasePassword`（面板生成并回传新密码）、`setDatabasePassword`、`deleteDatabase`；端点表同步登记 `databaseList`
- **文件**：`createDir`、`deleteDir`、`deleteFile`、`copyFile`、`readFile`、`saveFile`、`fileList`、`uploadFile`、`downloadToFile`、`unzip`
- **计划任务 / 查询**：`addCrontab`、`delCrontab`、`executeCrontabScript`、`crontabLogs`、`queryTable`
- **异步执行约定**：Linux CmsProPC 的 `/host/v1/crontab/execute` 与宝塔手动执行一致，启动脚本后立即返回 `started/pid`，脚本在独立会话中继续运行；SaaS 开通编排通过 `.done`/`.error` 标记和 `crontabLogs` 轮询结果，避免下载、解压、安装等长任务占住 HTTP 请求。
- **伪静态片段语义**：`siteRewrite` / `setSiteRewrite` 只转发文本，不解析规则内容。伪静态文件由面板按 server 级片段加载，`location` 块可写。两版面板（Windows 1.4.2+ / Linux）口径已统一：① 片段自带 `location /` 时不再生成默认 `location /`，由片段接管根路径（不再出现 `duplicate location "/"`）；② 站点没有入口 `index.php` 时，默认根路径用 `try_files $uri $uri/ =404;`，不把请求强行转发到 index.php；③ 伪静态文件存在但内容为空（内置模板「无伪静态」）时面板不生成任何根路径规则。站点管理页提示文案不再按 `os` 区分两种行为。

## 安全边界

- 调用仅使用 `X-Api-Key` 请求头传递密钥，密钥来自面板节点记录的 `api_sk`（加密落库，读取自动解密）。
- 请求地址与密钥不写入日志；接口失败信息截断 200 字符后抛出。
- CmsProPC 端路径类接口在 Go 层统一做「安装目录内」边界校验，阻止目录穿越。

## 1.9.2 变更：系统主站进站点列表并可管理

面板 `GET /host/v1/site/list` 首位现在返回一条 `id=0`、`is_main=true`、`protected=true` 的 **CmsPro 系统主站**（面板自带站点：控制面板后台与站点首页所在的那个 server 块），名称取站点访问地址、目录为站点 `www` 根。

主站已从「nginx 主配置里的内联 server 块」抽成正常站点配置（Windows `conf/vhosts/_main.conf`、Linux `conf/vhost/_main.conf`），因此与普通站点共用同一套面板接口：

- 可做：绑定自定义域名、伪静态、SSL、PHP 版本、文件管理、进管理页看基本信息。
- 不可做：删除、启动/停止（`site/delete|start|stop` 由面板守卫拒绝）；运行目录固定 `/public`（`site/run-path` 拒绝修改）；`site/config` 整段覆盖被拒绝；基础域名 `127.0.0.1` / `localhost` / `::1` 不可解绑。
- 列表页：该行显示「系统主站」徽标 + 管理 / 文件 / 访问按钮；`table` 事件对 `del|start|stop` 做前端兜底提示。
- 后端：`SiteController` 全部站点级接口（详情、域名、伪静态、SSL、运行目录候选、文件、数据库）的 ID 校验由 `<= 0` 放宽为 `< 0`，`id=0` 正常进入主站；`operate` 对 `id=0` 仍返回 `40301`「这是 CmsPro 系统主站（控制面板与后台所在站点），受保护：不能删除或停止；绑定域名、伪静态、SSL 请进「管理」设置」。
- 面板侧：`site/list` 里主站不再是临时拼出来的行，而是注册表成员；启动时把旧版残留在 `nginx.conf` 里的内联主站 server 块摘掉（备份 + `nginx -t` + 失败回滚），避免与新 `_main.conf` 抢同一个 `server_name`。

同版本附带的对话框与数据修复：

- **删除站点弹层按钮错位**：原来用 `layer` 的 `btn` 数组，按钮下标与 `yes`/`btn2` 回调配错，出现「点取消反而执行删除」。改为 `btn: false` + 弹层内自绘按钮，在 `success` 回调里按 id 显式绑定（取消只关窗，下一步才走最终确认），视觉顺序为「下一步」在左、「取消」在右。最终确认层文案改为 `确定删除 / 放弃`。
- **删除弹层误显示「数据库（未关联）」**：`list` 直接透传面板数据，不带库信息，而「管理 → 基本信息」用的是 `detail` 接口（含 `database`），导致同一站点两处结论不一致。现在 `list` 按当前页 `site_id` 批量补一份**精简摘要** `db: {db_name, db_user}`（一次 `whereIn` 查询，无 N+1，密码不进列表接口），弹层优先用 `db`，仍兼容 `detail` 返回的 `database`。

## 1.17.4 变更：站点删除失败原因回传

- 删除站点分支原先固定提示「站点配置已删除，请手动检查目录」，无论面板是否真的把目录删干净；现在把面板回传的 `message` 原样带到提示里（`站点配置已删除，但网站目录删除失败：<detail>`），`.user.ini` 这类 `chattr +i` 加固文件残留时能直接看到面板给出的未删路径。
- 同分支 `$result` 补 `[]` 初始化：面板异常被 `catch` 后仍会读取结果做提示，未初始化会在 PHP 8 下报未定义变量。
- 面板侧对应改动见仓库 `tools/pc`：`linuxinstall/sitedir.go` 新增站点目录删除 + 安全边界校验 + `reason`/`message` 回传。

## 1.17.3 变更：服务参数默认值与配置文件编辑器

- Nginx / PHP / MySQL / Redis 的参数 schema 增加 `default`，配置文件里缺失的项由面板回填宝塔默认值，避免整表提交时非文本字段空值触发“不能为空 / 超出允许范围”。
- Nginx「请求头缓冲区」默认 32KB、上限放宽到 1024KB；「请求体缓冲区」默认 512KB（宝塔 `proxy.conf` 的 512k），上限 2048KB。
- MySQL 缺失的表缓存、临时表、排序/读缓冲、线程堆栈、二进制日志缓存等参数补齐默认值；PHP 会话目录与 Redis 数据目录为空时按当前安装目录回填。
- 配置文件页 `.cfg-wrap` 固定 432px，行号列与 `.set-editor` 都设为 100% 高，修复多行文本框与容器不等高的问题。
- 前端 `paramField()` 兼容旧面板：接口未返回 `value` 时读取 `p.default`，不会渲染空输入框。
- 详细验证见 `服务管理默认值与配置编辑器-1.17.3.md`。

## 1.17.2 变更：服务管理重启不再打断后台

- PHP 参数、扩展、禁用函数保存后面板改为「先响应、2 秒后重启」，只重启 PHP-CGI / PHP-FPM，不再连带停 Nginx，避免 502 与 `ERR_CONNECTION_REFUSED`。
- 页面新增 `waitServiceBack()`：PHP / Nginx 重启后自动等服务恢复并刷新；停止 PHP/Nginx 时明确提示后台将不可访问。
- `gzip_min_length=1k`、`worker_processes=auto` 不再生成 `type=number` 输入框，消除浏览器 `The specified value "1k" cannot be parsed` 告警。
- 详细根因与验证见 `服务管理重启与参数兼容-1.17.2.md`。

