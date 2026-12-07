# CmsPro 虚拟主机应用 · 使用指南

> 应用版本：1.2.0

## 一、安装

在后台「应用市场 → 安装应用」上传本应用安装包。应用无数据库迁移，安装后通过服务提供者注册能力，并在后台左侧出现独立的「虚拟主机 → 站点管理 / 应用设置」菜单。

## 二、站点管理

后台进入 **虚拟主机 → 站点管理**，实时展示本地 CmsProPC 驱动下已创建的站点（数据直接读面板 `/host/v1/site/list`，不在本应用落库，也不缓存）。

- 支持按域名关键字搜索、分页（每页条数可切换）。
- 站点列表展示域名、站点目录、PHP 版本、运行状态与运行目录。
- 行内可执行**启动 / 停止 / 删除**；删除前有二次确认，删除不可恢复。
- 首次使用需在「应用设置 → 连接设置」填写**接口密钥**（从 CmsProPC 控制面板右上角「设置」复制），否则列表会提示「尚未配置接口密钥」。
- 「管理站点」操作需具备 `cmspro.vhost.site.operate` 权限，后端逐接口校验。

## 三、应用设置

后台进入 **虚拟主机 → 应用设置**，包含两个分页：

| 分页 | 设置项 | 作用 |
| --- | --- | --- |
| 连接设置 | 接口地址 | 默认 `http://127.0.0.1:9502`；节点在另一台机器时改为内网 IP |
| 连接设置 | 超时秒数 / 重试次数 | 控制 API 调用的等待与重试策略 |
| 调用设置 | 默认版本 | 新建站点默认使用的 PHP 两位版本编码（如 83） |

保存栏固定在页面底部，一次保存对两个分页的全部设置生效；每个字段名称右侧的问号图标悬停可查看用途与取值范围。

## 四、在 CmsProPC 控制面板开启 API

1. 双击桌面「CmsPro PC」图标打开控制面板。
2. 点击标题行最右侧的**设置**按钮。
3. 勾选**开启虚拟主机 API**，保存后 API 密钥自动生成。
4. 复制 API 密钥与接口地址（默认 `http://127.0.0.1:9502`）。
5. 若 Saas 部署在另一台机器，把监听范围切换为**局域网 0.0.0.0**，保存后**重启 CmsProPC 服务**生效，并把接口地址中的 `127.0.0.1` 改为该机器内网 IP。

> 密钥仅在 `X-Api-Key` 请求头中传递；重置后旧密钥立即失效。切换监听范围必须重启服务，仅修改开关与密钥则即时生效。

## 五、在 CmsproSaas 中添加面板节点

1. 进入 SaaS 平台 → **面板节点** → 新增。
2. 面板信息选择**面板类型：CmsProPC 系统**；面板系统自动锁定为 **Windows**。
3. 节点名称自定义；接口地址填第二步复制的地址；接口密钥填 API 密钥。
4. 站点根目录填 CmsProPC 的站点根（默认 `D:\CmsProPc\www\sites`）。
5. 绑定域名填泛解析域名（如 `saas.example.com`），点击**测试连接**，成功后自动同步 PHP 版本列表。

## 六、通过代码调用

```php
use App\Apps\CmsproVhost\Services\VhostCapability;

// $panel 为任意含 api_url / api_sk 属性的面板节点对象
$client = VhostCapability::client($panel, timeout: 30, retry: 1);

$siteId = $client->addSite('demo.example.com', 'D:/CmsProPc/www/sites/demo', '83');
$client->addDatabase('demo_db', 'demo_user', 'strong-password');
$client->setSiteRewrite($siteId, 'demo.example.com', 'RewriteEngine on');
```

也可通过容器获取：

```php
$client = app('vhost.api', ['panel' => $panel]);
$drivers = app('vhost.panel.drivers'); // ['cmspropc' => descriptor()]
```

上层应用若已按 `BtPanelClient` 的契约编写，无需改动调用代码——两者方法签名与返回结构一致。

## 七、常见排查

| 现象 | 原因与处理 |
| --- | --- |
| 提示「虚拟主机 API 未开启」 | 面板设置中未勾选 API 开关，或 `conf/pc.json` 的 `hostApiEnabled` 为 false |
| 提示「API 密钥无效」 | 密钥被重置过；从面板设置重新复制填入面板节点 |
| 连接超时 | 监听范围仅为 127.0.0.1 但 Saas 在另一台机器；切局域网并重启服务，检查防火墙放通 9502 |
| 站点创建后 404 | 站点根目录填写错误；用接口地址 `/host/v1/sites-path` 查询实际目录后修正节点配置 |
