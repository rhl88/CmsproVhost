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
// 网站目录树选择器：按绝对路径懒加载子目录
Route::get('/api/sites/{id}/browse-dirs', [SiteController::class, 'browseDirectories'])->whereNumber('id')->name('sites.browse-dirs');
Route::post('/api/sites/{id}/domains', [SiteController::class, 'syncDomains'])->whereNumber('id')->name('sites.domains');
Route::post('/api/sites/{id}/rewrite', [SiteController::class, 'saveRewrite'])->whereNumber('id')->name('sites.rewrite');
Route::post('/api/sites/{id}/ssl', [SiteController::class, 'saveSsl'])->whereNumber('id')->name('sites.ssl');

// ── 站点管理增强（面板 host API v8）─────────────────────────────────
// 聚合保存：域名端口 / 默认文档 / 限流 / 防盗链 / 强制HTTPS / 防跨站 / 访问日志 / 目录
Route::post('/api/sites/{id}/settings', [SiteController::class, 'saveSettings'])->whereNumber('id')->name('sites.settings');
// 子目录绑定：端口与独立伪静态
Route::post('/api/sites/{id}/dir-bindings/update', [SiteController::class, 'dirBindingUpdate'])->whereNumber('id')->name('sites.dir.update');
// 站点配置文件整段保存（面板先 nginx -t，失败自动回滚）
Route::post('/api/sites/{id}/config', [SiteController::class, 'saveConfig'])->whereNumber('id')->name('sites.config');
// 站点日志：查看（尾部 + 关键字）与下载
Route::get('/api/sites/{id}/logs', [SiteController::class, 'logs'])->whereNumber('id')->name('sites.logs');
Route::get('/api/sites/{id}/logs/download', [SiteController::class, 'logDownload'])->whereNumber('id')->name('sites.logs.download');
// 关闭站点 SSL（移除 443 与强制跳转，证书库保留）
Route::post('/api/sites/{id}/ssl/disable', [SiteController::class, 'sslDisable'])->whereNumber('id')->name('sites.ssl.disable');

// 全局证书库：列表 / 保存 / 删除 / 部署到站点 / 下载
Route::get('/api/certs', [SiteController::class, 'certs'])->name('certs.index');
Route::post('/api/certs', [SiteController::class, 'certSave'])->name('certs.save');
Route::post('/api/certs/{id}/delete', [SiteController::class, 'certDelete'])->whereNumber('id')->name('certs.delete');
Route::post('/api/certs/{id}/deploy', [SiteController::class, 'certDeploy'])->whereNumber('id')->name('certs.deploy');
Route::get('/api/certs/{id}/download', [SiteController::class, 'certDownload'])->whereNumber('id')->name('certs.download');

// 伪静态模板：内置 + 另存（模板库落 storage，不进数据库）
Route::get('/api/rewrite-templates', [SiteController::class, 'rewriteTemplates'])->name('rewrite.templates');
Route::post('/api/rewrite-templates', [SiteController::class, 'rewriteTemplateSave'])->name('rewrite.templates.save');
Route::post('/api/rewrite-templates/delete', [SiteController::class, 'rewriteTemplateDelete'])->name('rewrite.templates.delete');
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
Route::get('/api/databases/{id}/backups', [DatabaseController::class, 'backups'])->whereNumber('id')->name('databases.backups');
Route::get('/api/database-backups/{backup}/download', [DatabaseController::class, 'downloadBackup'])->whereNumber('backup')->name('databases.backups.download');
Route::post('/api/database-backups/{backup}/delete', [DatabaseController::class, 'deleteBackup'])->whereNumber('backup')->name('databases.backups.delete');
Route::post('/api/database-backups/{backup}/restore', [DatabaseController::class, 'restoreBackup'])->whereNumber('backup')->name('databases.backups.restore');
Route::post('/api/databases/{id}/import', [DatabaseController::class, 'importSql'])->whereNumber('id')->name('databases.import');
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
Route::get('/api/services/{service}/detail', [ServiceController::class, 'detail'])
    ->whereIn('service', ['nginx', 'php', 'mysql', 'redis'])
    ->name('services.detail');
Route::get('/api/services/{service}/config', [ServiceController::class, 'config'])
    ->whereIn('service', ['nginx', 'php', 'mysql', 'redis'])
    ->name('services.config');
Route::post('/api/services/{service}/config', [ServiceController::class, 'saveConfig'])
    ->whereIn('service', ['nginx', 'php', 'mysql', 'redis'])
    ->name('services.config.save');
Route::get('/api/services/{service}/log', [ServiceController::class, 'log'])
    ->whereIn('service', ['nginx', 'php', 'mysql', 'redis'])
    ->name('services.log');
Route::get('/api/services/{service}/load', [ServiceController::class, 'load'])
    ->whereIn('service', ['nginx', 'php', 'mysql', 'redis'])
    ->name('services.load');

// 参数与进阶运维（host API v10）
Route::get('/api/services/{service}/params', [ServiceController::class, 'params'])
    ->whereIn('service', ['nginx', 'php', 'mysql', 'redis'])
    ->name('services.params');
Route::post('/api/services/{service}/params', [ServiceController::class, 'saveParams'])
    ->whereIn('service', ['nginx', 'php', 'mysql', 'redis'])
    ->name('services.params.save');
Route::post('/api/services/{service}/port', [ServiceController::class, 'port'])
    ->whereIn('service', ['nginx', 'php', 'mysql', 'redis'])
    ->name('services.port');
Route::post('/api/services/{service}/log/clear', [ServiceController::class, 'clearLog'])
    ->whereIn('service', ['nginx', 'php', 'mysql', 'redis'])
    ->name('services.log.clear');
Route::get('/api/services/{service}/binlogs', [ServiceController::class, 'binlogs'])
    ->whereIn('service', ['nginx', 'php', 'mysql', 'redis'])
    ->name('services.binlogs');
Route::post('/api/services/{service}/binlogs/purge', [ServiceController::class, 'purgeBinlogs'])
    ->whereIn('service', ['nginx', 'php', 'mysql', 'redis'])
    ->name('services.binlogs.purge');
Route::post('/api/services/{service}/binlogs/toggle', [ServiceController::class, 'toggleBinlog'])
    ->whereIn('service', ['nginx', 'php', 'mysql', 'redis'])
    ->name('services.binlogs.toggle');
Route::get('/api/services/{service}/extensions', [ServiceController::class, 'extensions'])
    ->whereIn('service', ['nginx', 'php', 'mysql', 'redis'])
    ->name('services.extensions');
Route::post('/api/services/{service}/extensions', [ServiceController::class, 'toggleExtension'])
    ->whereIn('service', ['nginx', 'php', 'mysql', 'redis'])
    ->name('services.extensions.toggle');
Route::get('/api/services/{service}/session', [ServiceController::class, 'session'])
    ->whereIn('service', ['nginx', 'php', 'mysql', 'redis'])
    ->name('services.session');
Route::post('/api/services/{service}/session/clear', [ServiceController::class, 'clearSession'])
    ->whereIn('service', ['nginx', 'php', 'mysql', 'redis'])
    ->name('services.session.clear');
Route::get('/api/services/{service}/info', [ServiceController::class, 'phpInfo'])
    ->whereIn('service', ['nginx', 'php', 'mysql', 'redis'])
    ->name('services.info');
Route::get('/api/services/{service}/disable-functions', [ServiceController::class, 'disableFunctions'])
    ->whereIn('service', ['nginx', 'php', 'mysql', 'redis'])
    ->name('services.disable-functions');
Route::post('/api/services/{service}/disable-functions', [ServiceController::class, 'saveDisableFunctions'])
    ->whereIn('service', ['nginx', 'php', 'mysql', 'redis'])
    ->name('services.disable-functions.save');

// 运行指标与数据目录（host API v11）
Route::get('/api/services/{service}/nginx-status', [ServiceController::class, 'nginxStatus'])
    ->whereIn('service', ['nginx'])
    ->name('services.nginx-status');
Route::post('/api/services/{service}/nginx-status', [ServiceController::class, 'saveNginxStatus'])
    ->whereIn('service', ['nginx'])
    ->name('services.nginx-status.save');
Route::get('/api/services/{service}/fpm-status', [ServiceController::class, 'fpmStatus'])
    ->whereIn('service', ['php'])
    ->name('services.fpm-status');
Route::get('/api/services/{service}/datadir', [ServiceController::class, 'dataDir'])
    ->whereIn('service', ['mysql'])
    ->name('services.datadir');
Route::post('/api/services/{service}/datadir', [ServiceController::class, 'migrateDataDir'])
    ->whereIn('service', ['mysql'])
    ->name('services.datadir.migrate');

// 内存保护与扩展包安装（host API v12）
Route::get('/api/services/{service}/mem-guard', [ServiceController::class, 'memGuard'])
    ->whereIn('service', ['mysql'])
    ->name('services.mem-guard');
Route::post('/api/services/{service}/mem-guard', [ServiceController::class, 'saveMemGuard'])
    ->whereIn('service', ['mysql'])
    ->name('services.mem-guard.save');
Route::post('/api/services/{service}/extensions/install', [ServiceController::class, 'installExtension'])
    ->whereIn('service', ['php'])
    ->name('services.extensions.install');
Route::get('/api/services/{service}/mysql-status', [ServiceController::class, 'mysqlStatus'])
    ->whereIn('service', ['mysql'])
    ->name('services.mysql-status');
Route::post('/api/services/{service}/binlogs/delete', [ServiceController::class, 'deleteBinlog'])
    ->whereIn('service', ['mysql'])
    ->name('services.binlogs.delete');
Route::get('/api/services/{service}/config/backups', [ServiceController::class, 'configBackups'])
    ->whereIn('service', ['nginx', 'php', 'mysql', 'redis'])
    ->name('services.config.backups');
Route::post('/api/services/{service}/config/restore', [ServiceController::class, 'restoreConfig'])
    ->whereIn('service', ['nginx', 'php', 'mysql', 'redis'])
    ->name('services.config.restore');

Route::post('/api/services/{service}/{action}', [ServiceController::class, 'action'])
    ->whereIn('service', ['nginx', 'php', 'mysql', 'redis'])
    ->whereIn('action', ['start', 'stop', 'restart', 'reload'])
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
