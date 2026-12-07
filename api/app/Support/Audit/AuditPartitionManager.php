<?php

namespace App\Support\Audit;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

final class AuditPartitionManager
{
    public function partitionNameFor(Carbon $month): string
    {
        return 'audit_logs_'.$month->copy()->startOfMonth()->format('Y_m');
    }

    public function ensurePartitionFor(Carbon $month): bool
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return false;
        }

        $partition = $this->partitionNameFor($month);
        $from = $month->copy()->startOfMonth()->toDateString();
        $to = $month->copy()->startOfMonth()->addMonth()->toDateString();

        DB::statement(<<<SQL
            CREATE TABLE IF NOT EXISTS {$partition}
            PARTITION OF audit_logs
            FOR VALUES FROM ('{$from}') TO ('{$to}')
        SQL);

        return true;
    }

    public function partitionExists(Carbon $month): bool
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return false;
        }

        $partition = $this->partitionNameFor($month);

        $result = DB::selectOne(
            'SELECT 1 FROM pg_class WHERE relname = ?',
            [$partition],
        );

        return $result !== null;
    }
}
