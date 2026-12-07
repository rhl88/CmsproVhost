<?php

namespace App\Apps\CmsproVhost;

use App\Apps\CmsproVhost\Http\Middleware\ForceJsonResponse;
use App\Apps\CmsproVhost\Services\VhostApiClient;
use App\Apps\CmsproVhost\Services\VhostCapability;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider as BaseServiceProvider;

/**
 * 虚拟主机应用 · 服务提供者。
 *
 * 轻量桥接应用，无数据库表：注册能力描述与客户端工厂供上层应用调度，
 * 并提供独立的「应用设置」后台页面与 JSON 接口。
 */
class ServiceProvider extends BaseServiceProvider
{
    private const APP_PATH = 'app/Apps/CmsproVhost';

    public function register(): void
    {
        $this->mergeConfigFrom(
            base_path(self::APP_PATH . '/Config/vhost.php'),
            'apps.cmspro.vhost'
        );

        // 能力描述单例：上层读取 vhost.panel.drivers 获取面板驱动清单
        $this->app->singleton(VhostCapability::class, static fn () => new VhostCapability());
        $this->app->singleton('vhost.panel.drivers', static function () {
            return [VhostCapability::PANEL_NAME => VhostCapability::descriptor()];
        });

        // 客户端工厂：app('vhost.api', ['panel' => $panel, 'timeout' => 30, 'retry' => 1])
        $this->app->bind('vhost.api', static function ($app, array $params = []) {
            if (empty($params['panel'])) {
                throw new \InvalidArgumentException('构造虚拟主机客户端需要传入 panel 节点');
            }

            return new VhostApiClient(
                $params['panel'],
                (int) ($params['timeout'] ?? 30),
                (int) ($params['retry'] ?? 1)
            );
        });
    }

    public function boot(): void
    {
        $this->registerRoutes();
        $this->loadViews();
    }

    /** 后台应用设置路由（含强制 JSON 中间件，防 validate 失败 302） */
    protected function registerRoutes(): void
    {
        Route::prefix('admin/cmspro/vhost')
            ->middleware(['web', 'auth:admin', 'permission:admin', ForceJsonResponse::class])
            ->name('cmspro.vhost.admin.')
            ->group(base_path(self::APP_PATH . '/Routes/admin.php'));

        // 对外转发路由（服务端到服务端，供 CmsproSaas 节点调用）
        // 不挂 web/api 组：无 Session、无 CSRF、无限流；鉴权由 X-Api-Key 透传给面板。
        // 排除系统级非 www 跳转，避免 Saas 用裸域名调用时被 308 改写请求。
        Route::prefix('api/cmspro/vhost')
            ->middleware([])
            ->withoutMiddleware([\App\Http\Middleware\ForceWwwRedirect::class])
            ->name('cmspro.vhost.api.')
            ->group(base_path(self::APP_PATH . '/Routes/host-api.php'));
    }

    protected function loadViews(): void
    {
        $this->loadViewsFrom(base_path(self::APP_PATH . '/Views'), 'cmspro.vhost');
    }
}
