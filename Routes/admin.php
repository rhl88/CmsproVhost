<?php

/**
 * 虚拟主机应用 · 后台路由。
 *
 * 挂载信息（ServiceProvider::registerRoutes() 指定）：
 * - 前缀：admin/cmspro/vhost
 * - 中间件：web、auth:admin、permission:admin、ForceJsonResponse
 * - 路由名前缀：cmspro.vhost.admin.
 */

use App\Apps\CmsproVhost\Controllers\Admin\DatabaseController;
use App\Apps\CmsproVhost\Controllers\Admin\ServiceController;
use App\Apps\CmsproVhost\Controllers\Admin\SettingController;
use App\Apps\CmsproVhost\Controllers\Admin\SiteController;
use Illuminate\Support\Facades\Route;

// 站点管理（独立菜单入口）
Route::get('/sites', [SiteController::class, 'index'])->name('sites.index');
// 站点管理详情页（左侧导航：基本信息 / 域名 / 伪静态 / SSL）
Route::get('/sites/manage', [SiteController::class, 'manage'])->name('sites.manage');
Route::get('/api/sites', [SiteController::class, 'list'])->name('sites.list');
// 新增弹窗的辅助数据（面板站点根目录、已装 PHP 版本），失败不阻断表单
Route::get('/api/sites/meta', [SiteController::class, 'meta'])->name('sites.meta');
Route::post('/api/sites', [SiteController::class, 'store'])->name('sites.store');
Route::put('/api/sites/{id}', [SiteController::class, 'update'])->whereNumber('id')->name('sites.update');
// 详情页数据与分区保存
Route::get('/api/sites/{id}/detail', [SiteController::class, 'detail'])->whereNumber('id')->name('sites.detail');
// 站点数据库凭据：老站点补建（幂等）
Route::post('/api/sites/{id}/database', [SiteController::class, 'createDatabase'])->whereNumber('id')->name('sites.database');
// 站点数据库凭据：重设密码（面板生成并回传新密码）
Route::post('/api/sites/{id}/database/reset', [SiteController::class, 'resetDatabase'])->whereNumber('id')->name('sites.database.reset');
// 运行目录候选（站点目录下的一级子目录）
Route::get('/api/sites/{id}/directories', [SiteController::class, 'directories'])->whereNumber('id')->name('sites.directories');
Route::post('/api/sites/{id}/domains', [SiteController::class, 'syncDomains'])->whereNumber('id')->name('sites.domains');
Route::post('/api/sites/{id}/rewrite', [SiteController::class, 'saveRewrite'])->whereNumber('id')->name('sites.rewrite');
Route::post('/api/sites/{id}/ssl', [SiteController::class, 'saveSsl'])->whereNumber('id')->name('sites.ssl');
// 打开站点文件浏览（校验文件管理器应用与跨目录开关后返回跳转地址）
Route::get('/api/sites/{id}/files', [SiteController::class, 'files'])->whereNumber('id')->name('sites.files');
Route::post('/api/sites/{id}/start', [SiteController::class, 'start'])->whereNumber('id')->name('sites.start');
Route::post('/api/sites/{id}/stop', [SiteController::class, 'stop'])->whereNumber('id')->name('sites.stop');
Route::post('/api/sites/{id}/delete', [SiteController::class, 'destroy'])->whereNumber('id')->name('sites.delete');

// 数据库管理（独立菜单入口：MySQL / Redis 两个 tab）
Route::get('/databases', [DatabaseController::class, 'index'])->name('databases.index');
Route::get('/api/databases', [DatabaseController::class, 'list'])->name('databases.list');
// 新建数据库（库名/账号/密码留空时自动生成，可选关联站点）
Route::post('/api/databases', [DatabaseController::class, 'store'])->name('databases.store');
Route::post('/api/databases/{id}/password', [DatabaseController::class, 'resetPassword'])->whereNumber('id')->name('databases.password');
Route::post('/api/databases/{id}/backup', [DatabaseController::class, 'backup'])->whereNumber('id')->name('databases.backup');
Route::post('/api/databases/{id}/delete', [DatabaseController::class, 'destroy'])->whereNumber('id')->name('databases.delete');
// MySQL root 账号：查看与重设密码（面板 host API 未开放时降级为提示）
Route::get('/api/database-root', [DatabaseController::class, 'rootAccount'])->name('databases.root');
Route::post('/api/database-root/password', [DatabaseController::class, 'resetRootPassword'])->name('databases.root.password');
// Redis：信息 + 状态 + 启停（密码与端口仍以面板控制台为准）
Route::get('/api/redis/info', [DatabaseController::class, 'redisInfo'])->name('redis.info');
// Redis 键浏览/编辑/删除（面板未实现时控制器返回降级错误）
Route::get('/api/redis/keys', [DatabaseController::class, 'redisKeys'])->name('redis.keys');
Route::post('/api/redis/key/delete', [DatabaseController::class, 'redisKeyDelete'])->name('redis.key.delete');
Route::post('/api/redis/key/update', [DatabaseController::class, 'redisKeyUpdate'])->name('redis.key.update');
Route::get('/api/redis', [DatabaseController::class, 'redisStatus'])->name('redis.status');
Route::post('/api/redis/{action}', [DatabaseController::class, 'redisAction'])
    ->whereIn('action', ['start', 'stop', 'restart'])
    ->name('redis.action');

// 服务管理（独立菜单入口：Nginx / PHP / MySQL / Redis，连接地址取面板地址）
Route::get('/services', [ServiceController::class, 'index'])->name('services.index');
Route::get('/api/services', [ServiceController::class, 'status'])->name('services.status');
Route::post('/api/services/{service}/{action}', [ServiceController::class, 'action'])
    ->whereIn('service', ['nginx', 'php', 'mysql', 'redis'])
    ->whereIn('action', ['start', 'stop', 'restart'])
    ->name('services.action');

// 面板与环境组件版本更新（版本服务「面板维护」里启用的版本）
Route::get('/api/services/updates', [ServiceController::class, 'updates'])->name('services.updates');
Route::post('/api/services/panel/upgrade', [ServiceController::class, 'upgradePanel'])->name('services.panel.upgrade');
Route::post('/api/services/{service}/upgrade', [ServiceController::class, 'upgrade'])
    ->whereIn('service', ['nginx', 'php', 'mysql', 'redis'])
    ->name('services.upgrade');

// 应用设置（独立菜单入口）
Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');

// 设置读写接口（统一 JSON，校验失败走 422，不重定向）
Route::get('/api/settings', [SettingController::class, 'getConfig'])->name('settings.get');
Route::post('/api/settings', [SettingController::class, 'updateConfig'])->name('settings.update');
