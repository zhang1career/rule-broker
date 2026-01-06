<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ExtractTraceId
{
    /**
     * Handle an incoming request.
     * 提取 X-Request-Id 并存储到请求属性中，供整个请求生命周期使用
     *
     * @param Closure(Request): (Response) $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // 从 HTTP headers 中提取 X-Request-Id
        $traceId = $request->header('X-Request-Id');

        // 如果不存在，可以生成一个（可选）
        // $traceId = $traceId ?? uniqid('trace_', true);

        // 将 traceId 存储到请求属性中，这样可以在整个请求生命周期中访问
        if ($traceId) {
            $request->attributes->set('traceId', $traceId);
        }

        return $next($request);
    }
}

