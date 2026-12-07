<?php

namespace App\Domain\Scheduling\Actions;

use App\Domain\Scheduling\AppointmentConflictChecker;
use App\Models\Appointment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

final class RescheduleAppointment
{
    public function __construct(private readonly AppointmentConflictChecker $conflictChecker) {}

    /**
     * @param  array{starts_at: string, resource_id: string}  $payload
     */
    public function execute(Appointment $appointment, array $payload): Appointment
    {
        if ($appointment->starts_at->lte(now()->addHours(24))) {
            throw new ConflictHttpException('Umbuchung nur bis 24 Stunden vor Termin möglich.');
        }

        return DB::transaction(function () use ($appointment, $payload): Appointment {
            $startsAt = Carbon::parse($payload['starts_at']);
            $duration = $appointment->starts_at->diffInMinutes($appointment->ends_at);
            $endsAt = $startsAt->copy()->addMinutes($duration);

            $this->conflictChecker->assertNoOverlap(
                $payload['resource_id'],
                $startsAt,
                $endsAt,
                $appointment->id,
            );

            $appointment->update([
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'resource_id' => $payload['resource_id'],
            ]);

            return $appointment->fresh(['customer', 'vehicle', 'resource']);
        });
    }
}
