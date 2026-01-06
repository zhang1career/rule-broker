<?php

namespace App\Logging;

use Illuminate\Log\Logger;

class ConfigureTraceIdProcessor
{
    /**
     * 配置日志通道，添加 traceId processor
     *
     * @param Logger $logger
     * @return void
     */
    public function __invoke(Logger $logger): void
    {
        foreach ($logger->getHandlers() as $handler) {
            $handler->pushProcessor(new TraceIdProcessor());
        }
    }
}

