# 虚拟主机 应用文档

- 应用 ID：`cmspro.vhost`
- 文档版本：1.2.0
- 应用版本：1.2.0
- 依赖：PHP >= 8.3、CmsPro >= 5.0.0
- 官方地址：https://www.cmspro.cn/apps/cmspro.vhost

## 应用概述

轻量桥接应用，无数据库表。封装 CmsProPC 控制面板（Windows 常驻服务，默认 `127.0.0.1:9502`）的 `/host/v1/*` 接口，为 `CmsproSaas` 等上层应用提供与宝塔面板客户端同签名的调度能力；同时提供独立的「站点管理」后台页面（实时查看/启停/删除本地站点）与「应用设置」后台页面（配置接口地址、密钥、超时、重试与默认 PHP 版本）。

## 目录结构

```
CmsproVhost/
├── manifest.json                 应用声明（菜单、配置组、权限）
├── icon.svg                      应用图标（120×120）
├── ServiceProvider.php           能力注册、后台路由与视图命名空间
├── Install.php                   配置组三向同步与卸载清理
├── Config/vhost.php              默认配置兜底
├── Controllers/Admin/            站点管理与后台设置控制器、权限基类
├── Http/Middleware/              强制 JSON 响应中间件
├── Routes/admin.php              站点管理、后台页面与设置接口路由
├── Services/                     API 客户端、连接配置、异常、能力注册中心
├── Views/Admin/sites/            站点管理列表页
├── Views/Admin/settings/         应用设置页（双 Tab）
├── doc/                          三类应用文档
└── Tests/                        应用测试（打包时排除）
```

## 文档

- [特性清单](doc/CmsPro-虚拟主机应用-特性清单.md)
- [使用指南](doc/CmsPro-虚拟主机应用-使用指南.md)
- [扩展指南](doc/CmsPro-虚拟主机应用-扩展指南.md)
