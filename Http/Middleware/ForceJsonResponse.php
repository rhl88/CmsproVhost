<?php

namespace App\Apps\CmsproVhost\Http\Middleware;

use Closure;

/**
 * 强制请求声明 JSON 响应。
 * 避免 validate() 失败时因 Accept 非 JSON 被转成 302 重定向（常见问题第 1 章）。
 */
class ForceJsonResponse
{
    public function handle($request, Closure $next)
    {
        $request->headers->set('Accept', 'application/json');

        return $next($request);
    }
}
