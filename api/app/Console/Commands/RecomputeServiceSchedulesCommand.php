<?php

namespace App\Console\Commands;

use App\Domain\Automation\Schedules\RecomputeServiceSchedules;
use Illuminate\Console\Command;

class RecomputeServiceSchedulesCommand extends Command
{
    protected $signature = 'schedules:recompute {--vehicle= : Recompute schedules for a single vehicle id}';

    protected $description = 'Recompute service schedule due dates from service records';

    public function handle(RecomputeServiceSchedules $recomputeServiceSchedules): int
    {
        $vehicleId = $this->option('vehicle');
        $vehicleId = is_string($vehicleId) && $vehicleId !== '' ? $vehicleId : null;

        $updated = $recomputeServiceSchedules->execute($vehicleId);

        $this->info("Recomputed {$updated} service schedule(s).");

        return self::SUCCESS;
    }
}
