# CmsPro 虚拟主机应用 · 扩展指南

## 一、新增 API 能力

1. 在 CmsProPC 端 `tools/pc/src/manager/hostapi.go` 注册新路由（统一 `ok / data / message` 响应格式）。
2. 在 `Services/VhostApiClient.php` 增加同签名方法，内部调用 `request()` 并归一化返回值。
3. 在 `Services/VhostCapability::ENDPOINTS` 增加映射，使上层可发现该能力。
4. 在 `Tests/` 增加不依赖网络的契约测试。

## 二、CmsProPC 端接口约定

- 路径前缀：`/host/v1/*`
- 鉴权：`X-Api-Key: <面板设置中生成的密钥>`
- 请求：GET 用 query，POST 用 JSON
- 响应：`{"ok": true, "data": ...}`；失败为 `{"ok": false, "message": "..."}`
- 站点定位：优先传 `siteid`；仅传域名的接口由 Go 端 `siteFromQuery` 解析
- 路径参数：使用 Windows 绝对路径（正反斜杠均可），Go 端统一限制在安装目录内

## 三、对接其它面板驱动

`VhostCapability::descriptor()` 返回驱动描述（panel_name / panel_os / client / endpoints）。上层应用通过容器键 `vhost.panel.drivers` 读取数组并按 `panel_name` 分发。新增驱动时：

1. 实现与 `VhostApiClient` 同签名的客户端类。
2. 在 `ServiceProvider::register()` 的 `vhost.panel.drivers` 绑定中追加一项。
3. 上层无需硬编码新面板类型。

## 四、异常兼容

`VhostApiException` 在 CmsproSaas 已安装时继承 `BtPanelException`，使上层 `catch (BtPanelException)` 保持有效；未安装时继承 `RuntimeException`，应用可独立运行。修改异常层级前请确认上层捕获点。

## 五、打包注意

`.exportignore` 中目录项必须带尾部 `/`（如 `Tests/`），写成 `Tests` 不会生效。打包后实物验证：

```bash
unzip -l 导出包.zip | grep 'Tests/'
```

应无输出。
