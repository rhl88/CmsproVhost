# 虚拟主机应用（CmsproVhost）使用指南

CmsProPC 虚拟主机桥接应用：把 CmsProPC 控制面板的 `/host/v1/*` 能力封装为 PHP 客户端，
并可作为**节点代理**对外提供同路径转发接口，供中心 CmsproSaas 调度多台节点。

## 两种部署形态

| 形态 | 部署位置 | Saas 节点接口地址 |
| ---- | ---- | ---- |
| 单机 | Saas 与 CmsProPC 同一台机器 | `http://127.0.0.1:9502`（直连面板） |
| 多节点（推荐） | 每台节点服务器各装一套 CMSPRO + 本应用，Saas 只装一台 | `https://节点域名/api/cmspro/vhost` |

多节点形态下，CmsProPC 控制面板只监听 `127.0.0.1:9502`，Saas 无法跨机访问；
本应用在节点侧接收 Saas 请求后转发到本机面板，绕开该限制。

## 转发接口

- 地址：`/api/cmspro/vhost/host/v1/{面板路径}`，如 `https://node.example.com/api/cmspro/vhost/host/v1/ping`
- 方法：按面板接口映射（`site/rewrite`、`site/ssl`、`site/config` 读写同路径，跟随请求方法）
- 鉴权：`X-Api-Key` **原样透传**，本应用不校验、不另设密钥，由 CmsProPC 面板裁决
- 白名单：仅放行控制面板已注册的接口路径，目标地址固定取应用设置的「接口地址」，不接受外部指定，避免成为开放代理
- 不重试：建站/建库等写操作不自动重放，避免重复资源

## 站点管理（独立菜单）

- **查询**：按域名关键字过滤，分页参数 `page` / `per_page`。
- **新增**：搜索行右侧「添加站点」→ 填域名、站点目录（含盘符，填域名后按「网站路径」自动拼接）、PHP 版本（候选来自面板已装版本）、备注。新增时只填一个主域名。
  - **建站即建库**：站点创建成功后自动调面板 `database/add` 建库，库名形如 `vhost_` + 6 位随机串（建库前先 `database/find` 查重），账号与库名同名，同时把站点 ID 作为 `siteid` 传给面板建立「站点 → 数据库」关联。密码优先用面板回读值（面板 `api_version` ≥ 3 才回密码），面板不回时用本应用生成的 16 位随机串。凭据加密存于本应用表 `app_cmspro_vhost_site_databases`，管理页展示。建库失败不影响站点创建，只回带警告；面板对同名库返回既有记录时，若该库属于别的站点会自动换名重试，避免两个站点共用一个库。
  - 站点目录按面板系统自动提示：Windows 面板用 `D:/www/example.com`，Linux 面板用 `/www/example.com`；两种写法后端都接受（按面板 `ping` 返回的 `os` 判定，取不到时按站点根目录形态推断）。
- **编辑**：行内「编辑」打开独立「站点管理」页（左右导航四分区，改动即时生效，无需重启服务）：
  - **基本信息**：PHP 版本、运行目录、数据库。运行目录输入框可下拉选择当前站点目录下的一级子目录（`/` 表示站点根目录），也可手动填写多级路径；候选来自面板 `files/list`，面板不可达时降级为纯手动输入。数据库区块展示库名、账号、密码（默认掩码，可点「显示」查看、点「复制」复制），供站点部署 CMS 时填写；密码行末尾有「重设」——面板 `api_version` ≥ 3 时调 `POST /host/v1/site/database`，由面板生成强密码并同步站点 `.env`，新密码在弹窗里展示（可一键复制）；旧面板回落到 `database/password`，密码由本应用生成、不同步 `.env`（弹窗会提示）。
  - **域名管理**：主域名固定只读；附加域名以 tag 形式维护，输入后按回车加入、点 × 移除，点「保存域名」后与面板现状做差集（新增缺失、删除多余）后生效。
  - **伪静态**：编辑 nginx 伪静态规则，保存写入面板站点伪静态文件并自动重载。**两版面板的 include 位置不同**：Windows 面板把片段加载在 `server` 层，可以写 `location` 块；Linux 面板加载在默认 `location /` 之内，片段里再写 `location` 会触发 `"location" directive is not allowed here` 并导致 `nginx -t` 失败。页面提示与示例按面板 `os` 自适应（Linux 只给 `location` 内可用的指令），但根因在面板侧（Linux `serverBlock()` 的 include 层级），需 CmsProPC 改为 server 级加载。
  - **SSL 证书**：粘贴 PEM 证书与私钥（两者必须同时填写），保存后立即部署并重载。
- **删除 / 启停**：行内操作，删除不可恢复。
- **文件**：行内「文件」按钮打开「文件管理器」应用的文件浏览页，初始目录定位到该站点目录。前置条件：
  1. 已安装并启用 `cmspro.filemanager`，否则提示未安装/未启用；
  2. 站点目录在文件管理器根目录内可直接浏览；在根目录之外时，必须在「文件管理器 → 应用设置 → 跨目录」开启跨目录并勾选「查看」权限（跨目录依赖 `cmspro.localservice` 本地服务的 Go 进程，不受 `open_basedir` 限制）。

## 数据库管理（独立菜单）

菜单顺序：站点管理 → 数据库管理 → 服务管理 → 应用设置。页面用 tab 分「MySQL」「Redis」两块，数据全部实时取自面板，本应用不落库。

- **MySQL**：列表读面板 `GET /host/v1/database/list`（支持 `keyword` 关键字、`siteid` 站点过滤、分页），并把面板站点列表映射成「所属站点」显示域名；无站点关联时显示「未关联」。
  - **查看**：弹层展示库名、账号、密码、主机、端口、字符集与一段可直接粘贴到 `.env` 的连接配置，支持一键复制。
  - **重设密码**：可选「自动生成」（面板生成强密码，`api_version` ≥ 3 时同步站点 `.env`）或「手动输入」（8–64 位）。新密码只在弹层里显示一次，需当场复制；回包若带 `warning`（如站点 `.env` 未找到）会在弹层里提示。
  - **备份**：调面板 `POST /host/v1/database/backup`（mysqldump），备份文件落在面板侧备份目录。
  - **删除**：调面板 `POST /host/v1/database/delete`，会同时 DROP 数据库与账号，不可恢复（二次确认）。
- **Redis**：运行状态行显示状态、端口与小字「服务信息」入口（弹层展示版本、运行时长、连接数、内存、键总数、命中率、每秒命令、持久化）；下方为 DB0–DB15 键空间切换与键列表（键、值、类型、长度、有效期），支持模糊搜索、查看值、编辑 string 键、单个/批量删除。启停仍走 `POST /host/v1/service/admin`（`start` / `stop` / `restart`，停止需二次确认）。端口与密码属于面板控制台凭据，host API 未开放，需在 CmsProPC 控制台查看与修改。
- **创建数据库**：搜索行最右侧「创建数据库」→ 库名、账号留空时自动生成（`vhost_` + 6 位随机），密码留空自动生成 16 位随机串；可选「所属站点」建立绑定，可填备注。创建前先 `database/find` 查重，冲突自动换名重试；成功后弹窗展示库名/账号/密码，密码只显示这一次。
- **ROOT 账号**：搜索行最右侧「ROOT 账号」→ 查看 root 账号、主机、端口与密码（默认掩码，可显示/复制），并可在弹层内重设 root 密码（自动生成或手输，可选同步站点 `.env`）。**该功能依赖面板 host API 提供 `GET /host/v1/database/root` 与 `POST /host/v1/database/root`**，面板未开放时弹层给出说明与接口清单，不报错。
- **Redis 信息**：「服务信息」弹层展示版本、运行时长、客户端连接、内存占用（含上限）、键总数、命中率、每秒命令、持久化状态；DB 标签上的键数量来自 `GET /host/v1/redis/info` 的 `databases`。未开放 `redis/info` 时不影响 DB 标签与键列表。
- **Redis 键浏览**：依赖面板新增三个 host 接口，未实现时键表格区域显示降级说明：
  - `GET /host/v1/redis/keys?db=0&keyword=*test*&page=1&per_page=20`，返回 `{total, items:[{key,value,type,length,ttl}]}`（兼容 `name/val/value_type/value_length/expire` 字段名；`ttl=-1` 表示永久、`-2` 表示键不存在）。
  - `POST /host/v1/redis/key/delete`，body `{db,key}`。
  - `POST /host/v1/redis/key/update`，body `{db,key,value}`，仅建议支持 string 类型。
- **权限**：页面需 `cmspro.vhost.database.view`，写操作（重设密码、备份、删除、启停 Redis、编辑/删除键）需 `cmspro.vhost.database.operate`。

站点数据实时读面板 `/host/v1/site/list`，本应用不缓存站点列表。落库的只有站点数据库凭据（`app_cmspro_vhost_site_databases`，密码加密），定位是「展示缓存 + 历史兼容」：面板 `api_version` ≥ 3 起密码可通过 `database/find` 与 `site/database` 回读，密码的权威来源在面板。老站点（本版之前创建）在管理页显示「暂无数据库信息」，点「创建数据库」先查面板 `site/database`（有库直接按面板回填凭据），没有再按同一规则补建（幂等）。

## 服务管理（独立菜单）

菜单顺序：站点管理 → 数据库管理 → 服务管理 → 应用设置。**连接地址不单独配置，固定复用「应用设置 → 连接设置」的面板地址与接口密钥**，与站点、数据库管理共用同一套连接。

- 页面顶部展示：面板地址、连通状态、面板版本、接口版本（`api_version`）、操作系统、已装 PHP 版本。
- 四个服务卡片：**Nginx / PHP / MySQL / Redis**，各自显示运行状态（运行中 / 已停止 / 未知）与适用说明，操作按钮为启动、停止、重启；停止与重启都会二次确认。
- 状态来源：`GET /host/v1/service/status?name=…`；动作来源：`POST /host/v1/service/admin`（`{name,type}`）。
- 面板不可达时页面不报错：只显示「面板不可达」提示并保留上次读取到的空状态，便于先排查连接配置。
- **平台差异**：Windows 面板中 Nginx 与 PHP 同属 `web` 守护组，操作 PHP 会连带重启 Nginx；Linux 面板以 systemd 托管整套环境（非常驻服务模式）时不支持单独启停单个服务，面板会返回对应提示。
- **权限**：查看需 `cmspro.vhost.service.view`，启停需 `cmspro.vhost.service.operate`。

## 配置项（应用设置 → 连接设置）

| 项 | 说明 |
| ---- | ---- |
| 接口地址 | 本机 CmsProPC 面板地址，默认 `http://127.0.0.1:9502`；转发目标固定取此值 |
| 接口密钥 | 面板「设置」中的 API 密钥，仅本应用「站点管理」页使用；转发接口用 Saas 传来的密钥 |
| 超时秒数 | 单次请求最长等待，默认 30 |
| 重试次数 | 站内站点管理调用失败后的重试次数 |
| 网站路径 | 仅用于新增站点时自动拼接站点目录：如 `E:\wwwroot` + 域名 `xxx.com` → `E:\wwwroot\xxx.com`；留空则用面板返回的站点根目录 |

## 对接要点

1. 节点侧：安装 CMSPRO → 安装并启用本应用 → 安装 CmsProPC 并启用虚拟主机 API、生成密钥 → 应用设置填 `127.0.0.1:9502` 与密钥。
2. Saas 侧：新增面板节点，面板类型选「CmsProPC 系统」，接口地址填节点对外接口，密钥填该节点面板密钥。
3. 节点如启用强制 www 跳转，转发路由已排除该中间件，裸域名调用不会被 308 改写。
4. 节点防火墙需放行站点端口（默认 8080）；9502 面板端口无需对外暴露。

## 常见问题

| 现象 | 原因与处理 |
| ---- | ---- |
| 站点管理接口返回 `Exception::__construct(): Argument #2 ($code) must be of type int, string given` | 1.3.0 及更早版本在「未安装 CmsproSaas」的节点上，异常降级分支沿用了 PHP 内置异常签名，导致所有面板错误路径被覆盖成 TypeError。升级到 1.3.1 即可；同时说明当前 `接口密钥` 未配置（属于未配置时的报错路径）。 |
| 站点管理提示「尚未配置接口密钥」 | 到「应用设置 → 连接设置」填面板「设置」中的 API 密钥。 |
| 删除站点后目录仍在 | 面板 `/host/v1/site/delete` 目前只删站点记录、不删目录，属面板既有行为，需面板侧支持。 |
| Linux 节点上站点状态恒为「已停止」、PHP 版本/运行目录为空 | 1.3.4 及更早版本未归一 Linux 面板字段（`status` 为字符串、版本键为 `php`、运行目录键为 `runPath`）。1.3.5 起 `VhostApiClient` 统一归一为 Windows 口径，升级即可。 |
| Linux 保存伪静态报 `"location" directive is not allowed here` | Linux 面板把伪静态片段 include 在 `location /` 内，片段里不能写 `location`。本应用已按面板 `os` 自适应该提示，根因需面板改为 server 级加载。 |
| 数据库管理里 Redis 的端口、密码看不到 | 面板 host API 未开放 Redis 凭据读取，只能到 CmsProPC 控制台查看；本应用只提供状态与启停。 |
| ROOT 账号弹层提示「面板未开放 root 账号接口」 | 面板尚未提供 `/host/v1/database/root`（GET/POST），需 CmsProPC 补齐后本页自动生效。 |
| Redis 只显示运行状态、没有内存/键数 | 面板尚未提供 `/host/v1/redis/info`，补齐后「服务信息」弹层与 DB 键数量自动展示。 |
| Redis 键列表提示「面板暂未开放 Redis 键浏览接口」 | 面板尚未提供 `redis/keys`、`redis/key/delete`、`redis/key/update`，需 CmsProPC 团队按上文契约补齐；启停与状态不受影响。 |
| Linux 上「备份」提示暂未开放 | Linux 版面板 `database/backup` 仍为第二批能力，Windows 版已实现。 |
| 重设密码后站点连不上库 | 勾选了「同步 .env」但站点 `.env` 不存在或路径不在运行目录时，面板只改库密码不同步配置，页面会回带 `warning` 提示需手工更新。 |
