<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class IdempotencyMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $key = $request->header('X-Idempotency-Key');

        if (!$key) {
            return $next($request);
        }

        $cacheKey = "idempotency_{$key}";

        $fingerprint = hash('sha256', json_encode([
            $request->method(),
            $request->path(),
            $request->all(),
        ]));

        if (Cache::has($cacheKey)) {
            $cached = Cache::get($cacheKey);
            if ($cached['fingerprint'] !== $fingerprint) {
                return response()->json([
                    'error' => 'Idempotency key reused with different request payload'
                ], 409);
            }
            return response($cached['body'], $cached['status'])
                ->withHeaders($cached['headers'] + ['X-Cache' => 'HIT_IDEMPOTENT']);
        }

        $lock = Cache::lock("lock_{$cacheKey}", 10);

        try {
            $lock->block(5);
            if (Cache::has($cacheKey)) {
                $cached = Cache::get($cacheKey);
                return response($cached['body'], $cached['status'])
                    ->withHeaders($cached['headers'] + ['X-Cache' => 'HIT_IDEMPOTENT']);
            }
            $response = $next($request);
            if ($response->isSuccessful()) {
                Cache::put($cacheKey, [
                    'fingerprint' => $fingerprint,
                    'body' => $response->getContent(),
                    'status' => $response->getStatusCode(),
                    'headers' => $response->headers->all(),
                ], now()->addHours(24));
            }

            return $response;

        } finally {
            optional($lock)->release();
        }
    }

}
