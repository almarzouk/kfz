<?php

namespace App\Domain\Scheduling\Actions;

use App\Domain\Scheduling\AppointmentConflictChecker;
use App\Domain\Scheduling\States\AppointmentStatus;
use App\Models\Appointment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

final class UpdateAppointment
{
    public function __construct(private readonly AppointmentConflictChecker $conflictChecker) {}

    /**
     * @param array{
     *     customer_id?: string|null,
     *     vehicle_id?: string|null,
     *     work_order_id?: string|null,
     *     title?: string|null,
     *     service_type?: string|null,
     *     starts_at?: string,
     *     ends_at?: string,
     *     resource_id?: string,
     *     assigned_user_id?: string|null,
     *     status?: string,
     *     notes?: string|null
     * } $payload
     */
    public function execute(Appointment $appointment, array $payload): Appointment
    {
        return DB::transaction(function () use ($appointment, $payload): Appointment {
            $resourceId = $payload['resource_id'] ?? $appointment->resource_id;
            $startsAt = isset($payload['starts_at'])
                ? Carbon::parse($payload['starts_at'])
                : $appointment->starts_at;
            $endsAt = isset($payload['ends_at'])
                ? Carbon::parse($payload['ends_at'])
                : $appointment->ends_at;

            if ($resourceId !== null) {
                $this->conflictChecker->assertNoOverlap(
                    $resourceId,
                    $startsAt,
                    $endsAt,
                    $appointment->id,
                );
            }

            if (isset($payload['status'])) {
                $status = AppointmentStatus::tryFrom($payload['status']);

                if ($status !== null) {
                    $appointment->status = $status->value;
                }
            }

            if (array_key_exists('customer_id', $payload)) {
                $appointment->customer_id = $payload['customer_id'];
            }

            if (array_key_exists('vehicle_id', $payload)) {
                $appointment->vehicle_id = $payload['vehicle_id'];
            }

            if (array_key_exists('work_order_id', $payload)) {
                $appointment->work_order_id = $payload['work_order_id'];
            }

            if (array_key_exists('title', $payload)) {
                $appointment->title = $payload['title'];
            }

            if (array_key_exists('service_type', $payload)) {
                $appointment->service_type = $payload['service_type'];
            }

            if (array_key_exists('assigned_user_id', $payload)) {
                $appointment->assigned_user_id = $payload['assigned_user_id'];
            }

            if (array_key_exists('notes', $payload)) {
                $appointment->notes = $payload['notes'];
            }

            $appointment->starts_at = $startsAt;
            $appointment->ends_at = $endsAt;
            $appointment->resource_id = $resourceId;
            $appointment->save();

            return $appointment->refresh();
        });
    }
}
