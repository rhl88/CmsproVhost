<?php

/**
 * 虚拟主机应用 · 后台路由。
 *
 * 挂载信息（ServiceProvider::registerRoutes() 指定）：
 * - 前缀：admin/cmspro/vhost
 * - 中间件：web、auth:admin、permission:admin、ForceJsonResponse
 * - 路由名前缀：cmspro.vhost.admin.
 */

use App\Apps\CmsproVhost\Controllers\Admin\SettingController;
use Illuminate\Support\Facades\Route;

// 应用设置（独立菜单入口）
Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');

// 设置读写接口（统一 JSON，校验失败走 422，不重定向）
Route::get('/api/settings', [SettingController::class, 'getConfig'])->name('settings.get');
Route::post('/api/settings', [SettingController::class, 'updateConfig'])->name('settings.update');
