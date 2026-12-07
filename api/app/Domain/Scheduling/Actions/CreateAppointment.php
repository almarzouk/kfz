<?php

namespace App\Domain\Scheduling\Actions;

use App\Domain\Scheduling\AppointmentConflictChecker;
use App\Domain\Scheduling\Events\AppointmentBooked;
use App\Domain\Scheduling\States\AppointmentStatus;
use App\Models\Appointment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

final class CreateAppointment
{
    public function __construct(private readonly AppointmentConflictChecker $conflictChecker) {}

    /**
     * @param array{
     *     customer_id?: string|null,
     *     vehicle_id?: string|null,
     *     work_order_id?: string|null,
     *     title?: string|null,
     *     service_type?: string|null,
     *     starts_at: string,
     *     ends_at: string,
     *     resource_id: string,
     *     assigned_user_id?: string|null,
     *     status?: string,
     *     source?: string,
     *     automation_occurrence_id?: string|null,
     *     notes?: string|null
     * } $payload
     */
    public function execute(array $payload): Appointment
    {
        return DB::transaction(function () use ($payload): Appointment {
            $startsAt = Carbon::parse($payload['starts_at']);
            $endsAt = Carbon::parse($payload['ends_at']);

            $this->conflictChecker->assertNoOverlap(
                $payload['resource_id'],
                $startsAt,
                $endsAt,
            );

            $status = AppointmentStatus::tryFrom($payload['status'] ?? AppointmentStatus::Geplant->value)
                ?? AppointmentStatus::Geplant;

            $appointment = Appointment::query()->create([
                'customer_id' => $payload['customer_id'] ?? null,
                'vehicle_id' => $payload['vehicle_id'] ?? null,
                'work_order_id' => $payload['work_order_id'] ?? null,
                'title' => $payload['title'] ?? null,
                'service_type' => $payload['service_type'] ?? null,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'resource_id' => $payload['resource_id'],
                'assigned_user_id' => $payload['assigned_user_id'] ?? null,
                'status' => $status->value,
                'source' => $payload['source'] ?? 'manual',
                'automation_occurrence_id' => $payload['automation_occurrence_id'] ?? null,
                'notes' => $payload['notes'] ?? null,
            ]);

            AppointmentBooked::dispatch($appointment);

            return $appointment;
        });
    }
}
