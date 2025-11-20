<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Redis;

class IdempotencyMiddleware
{
    public function handle($request, Closure $next)
    {
        // Only apply to POST requests
        if ($request->isMethod('post')) {

            $key = $request->header('Idempotency-Key');

            if ($key) {
                $cacheKey = "idempotency:$key";

                // Check if a previous response exists
                $cached = Redis::get($cacheKey);
                if ($cached) {
                    // Return same response as before
                    $cachedData = json_decode($cached, true);
                    return response()->json($cachedData['data'] ?? $cachedData, $cachedData['status'] ?? 200);
                }

                // Continue to controller
                $response = $next($request);

                // Store response for 24h (including status code)
                $responseData = [
                    'data' => $response->getData(),
                    'status' => $response->getStatusCode(),
                ];
                Redis::setex($cacheKey, 86400, json_encode($responseData));

                return $response;
            }
        }

        return $next($request);
    }
}
