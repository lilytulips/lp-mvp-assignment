<?php

namespace App\Logging;

use Illuminate\Http\Request;
use Monolog\LogRecord;
use Monolog\Processor\ProcessorInterface;

class RequestIdProcessor implements ProcessorInterface
{
    public function __invoke(LogRecord $record): LogRecord
    {
        try {
            $request = app(Request::class);
            
            if ($request && $request->hasHeader('X-Request-ID')) {
                $record->extra['request_id'] = $request->header('X-Request-ID');
            }
        } catch (\Exception $e) {
            // Ignore if request is not available (e.g., in console context)
        }

        return $record;
    }
}

