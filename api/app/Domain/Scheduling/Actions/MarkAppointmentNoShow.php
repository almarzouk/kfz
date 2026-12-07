<?php

namespace App\Domain\Scheduling\Actions;

use App\Domain\Scheduling\Events\AppointmentMissed;
use App\Domain\Scheduling\States\AppointmentStatus;
use App\Models\Appointment;
use Illuminate\Support\Facades\DB;

final class MarkAppointmentNoShow
{
    public function execute(Appointment $appointment): Appointment
    {
        return DB::transaction(function () use ($appointment): Appointment {
            if ($appointment->status === AppointmentStatus::NoShow->value) {
                return $appointment;
            }

            $appointment->status = AppointmentStatus::NoShow->value;
            $appointment->save();

            AppointmentMissed::dispatch($appointment->refresh());

            return $appointment;
        });
    }
}
