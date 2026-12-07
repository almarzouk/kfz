<?php

namespace App\Console\Commands;

use App\Support\Audit\AuditPartitionManager;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class MaintainAuditPartitions extends Command
{
    protected $signature = 'audit:partition-maintain';

    protected $description = 'Ensure audit_logs monthly partitions exist for current and next month';

    public function handle(AuditPartitionManager $manager): int
    {
        $targets = [
            now()->startOfMonth(),
            now()->addMonth()->startOfMonth(),
        ];

        $created = 0;

        foreach ($targets as $month) {
            if ($manager->ensurePartitionFor(Carbon::instance($month))) {
                $created++;
                $this->info('Ensured partition: '.$manager->partitionNameFor(Carbon::instance($month)));
            }
        }

        if ($created === 0) {
            $this->info('Partition maintenance skipped (non-PostgreSQL driver).');
        }

        return self::SUCCESS;
    }
}
