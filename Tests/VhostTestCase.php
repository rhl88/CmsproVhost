<?php

namespace App\Apps\CmsproVhost\Tests;

use App\Enums\Status;
use App\Models\AdminRole;
use App\Models\AdminUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * 虚拟主机应用测试基类。
 *
 * 应用未安装时 ServiceProvider 不会被框架注册，测试中手动注册并调用 boot()
 * 以加载后台路由与视图命名空间；配置组由 Install::seedDefaultConfigs() 播种。
 */
abstract class VhostTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->registerVhostProvider();
    }

    protected function registerVhostProvider(): void
    {
        $provider = $this->app->register(\App\Apps\CmsproVhost\ServiceProvider::class);
        if ($provider && method_exists($provider, 'boot')) {
            $this->app->call([$provider, 'boot']);
        }
    }

    protected function seedAppConfigs(): void
    {
        $install = new \App\Apps\CmsproVhost\Install();
        $method = new \ReflectionMethod($install, 'seedDefaultConfigs');
        $method->setAccessible(true);
        $method->invoke($install);
    }

    protected function actingAdmin(): AdminUser
    {
        $admin = AdminUser::create([
            'username' => 'admin_' . uniqid(),
            'password' => bcrypt('123456'),
            'name' => '测试管理员',
            'status' => 1,
        ]);
        $role = AdminRole::firstOrCreate(
            ['code' => 'super_admin'],
            [
                'name' => '超级管理员',
                'description' => '系统内置超级管理员',
                'parent_id' => 0,
                'sort' => 0,
                'status' => Status::ENABLED,
            ]
        );
        $admin->roles()->attach($role->id);
        $this->actingAs($admin, 'admin');

        return $admin;
    }
}
