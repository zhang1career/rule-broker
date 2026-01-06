<?php

namespace App\Logging;

use App\Utils\TraceUtil;
use Monolog\LogRecord;
use Monolog\Processor\ProcessorInterface;

class TraceIdProcessor implements ProcessorInterface
{
    /**
     * 自动在所有日志记录中添加 traceId
     *
     * @param LogRecord $record
     * @return LogRecord
     */
    public function __invoke(LogRecord $record): LogRecord
    {
        $traceId = TraceUtil::getTraceId();
        
        if ($traceId) {
            $record->extra['traceId'] = $traceId;
        }
        
        return $record;
    }
}

