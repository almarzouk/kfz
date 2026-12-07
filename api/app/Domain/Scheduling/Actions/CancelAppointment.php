<?php

namespace App\Domain\Scheduling\Actions;

use App\Domain\Scheduling\States\AppointmentStatus;
use App\Models\Appointment;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

final class CancelAppointment
{
    public function execute(Appointment $appointment, ?string $reason = null): Appointment
    {
        if ($appointment->status === AppointmentStatus::Storniert->value) {
            return $appointment;
        }

        if ($appointment->starts_at->lte(now()->addHours(24))) {
            throw new ConflictHttpException('Stornierung nur bis 24 Stunden vor Termin möglich.');
        }

        $appointment->update([
            'status' => AppointmentStatus::Storniert->value,
            'notes' => trim(($appointment->notes ?? '').($reason ? "\nStorno: {$reason}" : '')),
        ]);

        return $appointment->fresh();
    }
}
