<?php

/**
 * 虚拟主机应用 · 对外转发路由（服务端到服务端）。
 *
 * 挂载信息（ServiceProvider::registerRoutes() 指定）：
 * - 前缀：api/cmspro/vhost → 完整地址 /api/cmspro/vhost/host/v1/{path}
 * - 中间件：无（不挂 web/api 组）：无 Session、无 CSRF、无限流，
 *   鉴权由 X-Api-Key 透传给 CmsProPC 面板裁决
 *
 * CmsproSaas 节点表单的接口地址填 https://节点域名/api/cmspro/vhost，
 * 其 VhostApiClient 拼接 /host/v1/xxx 后正好命中本组路由。
 */

use App\Apps\CmsproVhost\Controllers\HostApiController;
use Illuminate\Support\Facades\Route;

Route::any('/host/v1/{path}', [HostApiController::class, 'proxy'])
    ->where('path', '.+')
    ->name('host.api.proxy');
