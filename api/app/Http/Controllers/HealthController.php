<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;

class HealthController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $checks = [
            'database' => $this->checkDatabase(),
            'redis' => $this->checkRedis(),
            'queue' => $this->checkQueueHeartbeat(),
        ];

        $healthy = ! in_array(false, $checks, true);

        return response()->json([
            'status' => $healthy ? 'ok' : 'degraded',
            'timestamp' => now()->toIso8601String(),
            'checks' => $checks,
        ], $healthy ? 200 : 503);
    }

    private function checkDatabase(): bool
    {
        try {
            DB::connection()->getPdo();

            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    private function checkRedis(): bool
    {
        if (app()->environment('testing')) {
            return true;
        }

        try {
            Redis::connection()->ping();

            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    private function checkQueueHeartbeat(): bool
    {
        if (app()->environment('testing')) {
            return true;
        }

        $heartbeat = Cache::get('ops:queue_heartbeat_at');

        if (! is_string($heartbeat) || $heartbeat === '') {
            return false;
        }

        try {
            return now()->diffInMinutes(Carbon::parse($heartbeat)) <= 5;
        } catch (\Throwable) {
            return false;
        }
    }
}
