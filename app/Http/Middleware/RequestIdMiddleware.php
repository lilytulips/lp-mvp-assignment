<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Str;

class RequestIdMiddleware
{
    public function handle($request, Closure $next)
    {
        // If client doesn't send one, generate one
        $requestId = $request->header('X-Request-ID', Str::uuid()->toString());

        // Add ID to request for logging
        $request->headers->set('X-Request-ID', $requestId);

        // Process request
        $response = $next($request);

        // Add it to response headers
        $response->headers->set('X-Request-ID', $requestId);

        return $response;
    }
}
