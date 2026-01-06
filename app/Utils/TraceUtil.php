<?php

namespace App\Utils;

use Illuminate\Http\Request;

class TraceUtil
{
    /**
     * 获取当前请求的 traceId
     * 
     * @param Request|null $request 可选，如果不提供则从当前请求获取
     * @return string|null
     */
    public static function getTraceId(?Request $request = null): ?string
    {
        $request = $request ?? request();
        
        if (!$request) {
            return null;
        }
        
        // 从请求属性中获取 traceId（由中间件设置）
        return $request->attributes->get('traceId');
    }
}

