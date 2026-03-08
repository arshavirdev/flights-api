<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redis;
use Symfony\Component\HttpFoundation\Response;

class IdempotencyMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! in_array($request->method(), ['POST', 'PUT', 'PATCH'])) {
            return $next($request);
        }

        $idempotencyKey = $request->header('Idempotency-Key');

        if (! $idempotencyKey) {
            return $next($request);
        }

        $endpoint = $request->path();
        $cacheKey = "idempotency:{$endpoint}:{$idempotencyKey}";

        $cached = Redis::get($cacheKey);

        if ($cached) {
            $response = json_decode($cached, true);

            return response()->json($response['body'] ?? null, $response['status'] ?? 200);
        }

        $response = $next($request);

        $data = json_encode([
            'status' => $response->getStatusCode(),
            'body' => json_decode($response->getContent(), true),
        ]);

        Redis::setex($cacheKey, 86400, $data); // 24 hours TTL

        return $response;
    }
}
