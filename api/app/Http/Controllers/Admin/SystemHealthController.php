<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Operational snapshot for the platform admin. Every probe is isolated: one
 * failing dependency is reported as such and never fails the whole response.
 * Values that cannot be observed from inside the API container are reported
 * as unavailable instead of being guessed.
 */
class SystemHealthController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return response()->json(['data' => [
            'checked_at' => now()->toIso8601String(),
            'app' => [
                'environment' => app()->environment(),
                'php_version' => PHP_VERSION,
                'laravel_version' => app()->version(),
            ],
            'database' => $this->database(),
            'redis' => $this->redis(),
            'queue' => $this->queue(),
            'scheduler' => $this->scheduler(),
            'gotenberg' => $this->gotenberg(),
            'disk' => $this->disk(),
            'backup' => $this->backup(),
        ]]);
    }

    /** @return array<string, mixed> */
    private function database(): array
    {
        $started = microtime(true);

        try {
            DB::select('select 1');
            $latency = $this->elapsedMs($started);
            $driver = DB::connection()->getDriverName();
            $size = null;

            if ($driver === 'pgsql') {
                $value = DB::scalar('select pg_database_size(current_database())');
                $size = is_numeric($value) ? (int) $value : null;
            }

            return ['status' => 'ok', 'driver' => $driver, 'latency_ms' => $latency, 'size_bytes' => $size];
        } catch (Throwable $e) {
            return ['status' => 'error', 'message' => $this->message($e)];
        }
    }

    /** @return array<string, mixed> */
    private function redis(): array
    {
        $started = microtime(true);

        try {
            Redis::connection()->ping();

            return ['status' => 'ok', 'latency_ms' => $this->elapsedMs($started)];
        } catch (Throwable $e) {
            return ['status' => 'error', 'message' => $this->message($e)];
        }
    }

    /** @return array<string, mixed> */
    private function queue(): array
    {
        $connection = (string) config('queue.default');
        $result = ['connection' => $connection, 'size' => null, 'failed_jobs' => null, 'status' => 'ok'];

        try {
            $result['size'] = Queue::connection($connection)->size();
        } catch (Throwable $e) {
            $result['status'] = 'error';
            $result['message'] = $this->message($e);
        }

        try {
            if (Schema::hasTable('failed_jobs')) {
                $result['failed_jobs'] = DB::table('failed_jobs')->count();
            }
        } catch (Throwable) {
            // reported as null
        }

        if ($result['status'] === 'ok' && is_int($result['failed_jobs']) && $result['failed_jobs'] > 0) {
            $result['status'] = 'warning';
        }

        return $result;
    }

    /**
     * The scheduler writes a heartbeat every minute (routes/console.php).
     *
     * @return array<string, mixed>
     */
    private function scheduler(): array
    {
        try {
            $heartbeat = Cache::get('ops:queue_heartbeat_at');
        } catch (Throwable $e) {
            return ['status' => 'error', 'last_heartbeat_at' => null, 'message' => $this->message($e)];
        }

        if (! is_string($heartbeat) || $heartbeat === '') {
            return ['status' => 'unknown', 'last_heartbeat_at' => null];
        }

        $at = Carbon::parse($heartbeat);

        return [
            'status' => $at->diffInMinutes(now()) <= 5 ? 'ok' : 'warning',
            'last_heartbeat_at' => $at->toIso8601String(),
        ];
    }

    /** @return array<string, mixed> */
    private function gotenberg(): array
    {
        $url = rtrim((string) config('services.gotenberg.url'), '/');

        if ($url === '') {
            return ['status' => 'unknown', 'message' => 'GOTENBERG_URL ist nicht gesetzt.'];
        }

        $started = microtime(true);

        try {
            $response = Http::connectTimeout(2)->timeout(3)->get("{$url}/health");

            return [
                'status' => $response->successful() ? 'ok' : 'error',
                'http_status' => $response->status(),
                'latency_ms' => $this->elapsedMs($started),
            ];
        } catch (Throwable $e) {
            return ['status' => 'error', 'message' => $this->message($e)];
        }
    }

    /** @return array<string, mixed> */
    private function disk(): array
    {
        $path = storage_path('app');
        $free = @disk_free_space($path);
        $total = @disk_total_space($path);

        if ($free === false || $total === false || $total <= 0) {
            return ['status' => 'unknown', 'free_bytes' => null, 'total_bytes' => null, 'used_percent' => null];
        }

        $usedPercent = round((1 - $free / $total) * 100, 1);

        return [
            'status' => $usedPercent >= 90 ? 'warning' : 'ok',
            'free_bytes' => (int) $free,
            'total_bytes' => (int) $total,
            'used_percent' => $usedPercent,
        ];
    }

    /**
     * Backups run on the host, outside this container. Only reported when the
     * host provides a status file (KFZ_BACKUP_STATUS_FILE); never guessed.
     *
     * @return array<string, mixed>
     */
    private function backup(): array
    {
        $file = config('platform_admin.backup_status_file');

        if (! is_string($file) || $file === '' || ! is_file($file) || ! is_readable($file)) {
            return ['status' => 'unavailable', 'last_backup_at' => null];
        }

        $content = trim((string) @file_get_contents($file, length: 64));
        $at = null;

        if ($content !== '') {
            try {
                $at = Carbon::parse($content);
            } catch (Throwable) {
                $at = null;
            }
        }

        if ($at === null) {
            $mtime = @filemtime($file);
            $at = $mtime !== false ? Carbon::createFromTimestamp($mtime) : null;
        }

        if ($at === null) {
            return ['status' => 'unavailable', 'last_backup_at' => null];
        }

        return [
            'status' => $at->diffInHours(now()) <= 26 ? 'ok' : 'warning',
            'last_backup_at' => $at->toIso8601String(),
        ];
    }

    private function elapsedMs(float $started): int
    {
        return (int) round((microtime(true) - $started) * 1000);
    }

    private function message(Throwable $e): string
    {
        return mb_substr($e->getMessage(), 0, 200);
    }
}
