<?php

namespace App\Apps\CmsproVhost\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;

/**
 * 后台控制器基类：统一后端权限校验与无权限响应。
 * 前端 data-permission 只做体验优化，不能替代此处校验。
 */
abstract class BaseController extends Controller
{
    protected const PERMISSION_PREFIX = 'cmspro.vhost.';

    /** 校验当前管理员是否具备指定权限（super_admin 由系统模型直接放行） */
    protected function hasPermission(string $code): bool
    {
        $user = auth('admin')->user();

        return $user !== null && $user->hasPermission(static::PERMISSION_PREFIX . $code);
    }

    protected function forbidden(string $action = '执行该操作'): JsonResponse
    {
        return response()->json(ApiResponse::error(40301, '无权' . $action));
    }
}
