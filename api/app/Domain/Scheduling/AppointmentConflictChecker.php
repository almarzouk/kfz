<?php

namespace App\Domain\Scheduling;

use App\Domain\Scheduling\Exceptions\AppointmentConflictException;
use App\Domain\Scheduling\States\AppointmentStatus;
use App\Models\Appointment;
use App\Models\WorkshopResource;
use Illuminate\Support\Carbon;

final class AppointmentConflictChecker
{
    public function assertNoOverlap(
        string $resourceId,
        Carbon $startsAt,
        Carbon $endsAt,
        ?string $excludeAppointmentId = null,
    ): void {
        if ($startsAt->greaterThanOrEqualTo($endsAt)) {
            throw AppointmentConflictException::overlapping();
        }

        $resource = WorkshopResource::query()->lockForUpdate()->findOrFail($resourceId);
        $capacity = max(1, (int) $resource->capacity);

        $query = Appointment::query()
            ->where('resource_id', $resourceId)
            ->whereIn('status', AppointmentStatus::blockingStatuses())
            ->where('starts_at', '<', $endsAt)
            ->where('ends_at', '>', $startsAt);

        if ($excludeAppointmentId !== null) {
            $query->where('id', '!=', $excludeAppointmentId);
        }

        if ($query->count() >= $capacity) {
            throw AppointmentConflictException::overlapping();
        }
    }
}
