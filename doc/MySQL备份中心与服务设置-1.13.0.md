# MySQL 备份中心与服务设置 · 1.13.0

本版把数据库备份从「点一下生成一个文件」补成完整的备份中心，并把服务管理从「只能启停」扩展到可查看详情、编辑配置、看日志、看负载的宝塔式面板。面板 host API 同步升到 **v9**，旧版面板不提供这些接口，需配合新版 CmsProPC 使用。

## 一、数据库：备份中心

入口：数据库管理 → 行内「备份」按钮，打开备份中心弹层。

| 能力 | 说明 |
| --- | --- |
| 立即备份 | 调面板 `mysqldump` 生成 `db_{库名}_{时间}.sql`，记录写入面板备份表 |
| 备份列表 | 显示文件名、所属数据库、大小、时间、文件是否还在 |
| 下载 | 由 PHP 转发面板二进制流，按「库名_时间.sql」下载 |
| 恢复 | 把备份文件回流给 `mysql` 客户端，恢复进备份记录对应的库；默认先自动备份当前库再恢复，自动备份失败即中止 |
| 导入 SQL | 上传 `.sql` / `.txt`（≤100MB），面板侧限制 512MB；校验扩展名 + 文件头，拒绝 ZIP/二进制；默认导入前自动备份 |
| 删除 | 同时删文件与备份记录 |

实现要点：

- 备份/恢复/导入都走流式管道（面板 `cmd.Stdout`/`cmd.Stdin` 直连文件与 `mysql`），大库不进内存。
- 面板下载接口只接受备份记录里的文件名（取 `filepath.Base`），不接受任意路径，天然防目录穿越。
- PHP 侧对四类重操作调用 `set_time_limit(0)` + `ignore_user_abort(true)`，避免大库在中途被 PHP 超时打断；但 Web 服务器（nginx `fastcgi_read_timeout`）仍可能先超时，超大库建议直接在面板操作。

## 二、服务管理：设置弹层

入口：服务管理 → 每张服务卡右上「设置」，弹层四个 Tab。

| Tab | 内容 |
| --- | --- |
| 服务 | 名称、运行状态、端口、程序路径、版本、配置路径、数据目录、日志清单（路径/是否存在/大小）、重载方式 |
| 配置文件 | 读取主配置文件全文，可「仅保存」「保存并重载」「重新读取」 |
| 日志 | 选择日志类型（错误/访问/慢日志等）与行数，查看末尾内容 |
| 负载 | 进程数、内存占用；MySQL 追加 `SHOW GLOBAL STATUS` 精选指标，Redis 追加 `INFO` 解析结果 |

保存配置的安全链路：备份 `xxx.bak-时间戳` → 临时文件写入后原子 rename → 语法校验 → 失败回滚原内容 → 可选重载。

校验方式：

- nginx：`nginx -t`
- PHP：`php -c <ini> -r "echo 'ok';"`
- MySQL：`mysqld --validate-config`（低于 8.0.16 不认识该参数时按「无法校验」放行）
- Redis：没有只读校验参数，保存即生效，界面已提示

重载行为：nginx 走 `nginx -s reload`；PHP/MySQL/Redis 在常驻模式下重启对应进程，systemd 模式走 `systemctl restart`，界面提示「会短暂中断」。

## 三、接口清单（host API v9）

```text
GET  /host/v1/database/backups?id=
GET  /host/v1/database/backup/download?id=
POST /host/v1/database/backup/delete     {id}
POST /host/v1/database/backup/restore    {id}
POST /host/v1/database/import?id=        multipart: sql
GET  /host/v1/service/detail?name=
GET  /host/v1/service/config?name=
POST /host/v1/service/config             {name,content,reload}
GET  /host/v1/service/log?name=&type=&lines=
GET  /host/v1/service/load?name=
```

## 四、已知边界

- nginx / PHP 的负载目前只给进程级指标；连接数、请求数、队列需要开启 `stub_status` / FPM `status` 才有，接口已用 `note` 字段说明。
- 宝塔截图里的进阶项（MySQL 数据目录迁移、端口修改、二进制日志管理、内存保护，PHP 扩展安装/禁用函数/Session 清理，Nginx 版本切换）尚未实现，属下一批。
- 旧面板（1.1.3，host API v8）访问这些新接口会 404，需升级面板到配套版本。

## 五、验证

- 应用测试：`php artisan test app/Apps/CmsproVhost/Tests` → 122 passed / 576 assertions。
- 面板：`go vet`、Windows 构建、Linux amd64 交叉编译通过；两个管理页内联脚本 `node --check` 通过。
- 尚未做真机验收：真实 `mysqldump`/`mysql` 导入、`nginx -t`、`mysqld --validate-config` 与重启行为需在装有面板的机器上再跑一遍。
