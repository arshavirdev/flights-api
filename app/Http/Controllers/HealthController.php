<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Throwable;

class HealthController extends Controller
{
    public function check(): JsonResponse
    {
        $health = [
            'timestamp' => now()->toIso8601String(),
            'services' => [
                'database' => $this->checkDatabase(),
                'redis' => $this->checkRedis(),
            ],
        ];

        $allHealthy = collect($health['services'])->every(fn ($service) => $service['status'] === 'healthy');

        $health['status'] = $allHealthy ? 'healthy' : 'degraded';

        return response()->json($health, $allHealthy ? 200 : 503);
    }

    private function checkDatabase(): array
    {
        try {
            DB::connection()->getPdo();

            return ['status' => 'healthy'];
        } catch (Throwable $e) {
            return [
                'status' => 'unhealthy',
                'error' => 'Database connection failed',
                'details' => $e->getMessage(),
            ];
        }
    }

    private function checkRedis(): array
    {
        try {
            Redis::ping();

            return ['status' => 'healthy'];
        } catch (Throwable $e) {
            return [
                'status' => 'unhealthy',
                'error' => 'Redis connection failed',
                'details' => $e->getMessage(),
            ];
        }
    }
}
