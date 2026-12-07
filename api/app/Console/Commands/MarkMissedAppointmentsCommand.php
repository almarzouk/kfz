<?php

namespace App\Console\Commands;

use App\Domain\Scheduling\Actions\MarkMissedAppointments;
use Illuminate\Console\Command;

final class MarkMissedAppointmentsCommand extends Command
{
    protected $signature = 'appointments:mark-missed';

    protected $description = 'Mark past appointments as no-show and emit AppointmentMissed events';

    public function handle(MarkMissedAppointments $markMissedAppointments): int
    {
        $count = $markMissedAppointments->execute();

        $this->info("Marked {$count} appointment(s) as no-show.");

        return self::SUCCESS;
    }
}
