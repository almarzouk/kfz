<?php

namespace App\Domain\Scheduling\Actions;

use App\Domain\Scheduling\Events\AppointmentMissed;
use App\Domain\Scheduling\States\AppointmentStatus;
use App\Models\Appointment;
use Illuminate\Support\Carbon;

final class MarkMissedAppointments
{
    public function execute(?Carbon $asOf = null): int
    {
        $cutoff = ($asOf ?? now())->copy()->startOfDay();
        $marked = 0;

        Appointment::withoutCompanyScope()
            ->whereIn('status', AppointmentStatus::missedCandidates())
            ->where('ends_at', '<', $cutoff)
            ->orderBy('id')
            ->chunkById(100, function ($appointments) use (&$marked): void {
                foreach ($appointments as $appointment) {
                    $appointment->status = AppointmentStatus::NoShow->value;
                    $appointment->save();

                    AppointmentMissed::dispatch($appointment->refresh());
                    $marked++;
                }
            });

        return $marked;
    }
}
