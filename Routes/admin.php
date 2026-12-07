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
use App\Apps\CmsproVhost\Controllers\Admin\SiteController;
use Illuminate\Support\Facades\Route;

// 站点管理（独立菜单入口）
Route::get('/sites', [SiteController::class, 'index'])->name('sites.index');
Route::get('/api/sites', [SiteController::class, 'list'])->name('sites.list');
// 新增弹窗的辅助数据（面板站点根目录、已装 PHP 版本），失败不阻断表单
Route::get('/api/sites/meta', [SiteController::class, 'meta'])->name('sites.meta');
Route::post('/api/sites', [SiteController::class, 'store'])->name('sites.store');
Route::put('/api/sites/{id}', [SiteController::class, 'update'])->whereNumber('id')->name('sites.update');
Route::post('/api/sites/{id}/start', [SiteController::class, 'start'])->whereNumber('id')->name('sites.start');
Route::post('/api/sites/{id}/stop', [SiteController::class, 'stop'])->whereNumber('id')->name('sites.stop');
Route::post('/api/sites/{id}/delete', [SiteController::class, 'destroy'])->whereNumber('id')->name('sites.delete');

// 应用设置（独立菜单入口）
Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');

// 设置读写接口（统一 JSON，校验失败走 422，不重定向）
Route::get('/api/settings', [SettingController::class, 'getConfig'])->name('settings.get');
Route::post('/api/settings', [SettingController::class, 'updateConfig'])->name('settings.update');
