<?php

namespace App\Domain\Scheduling;

use App\Domain\Scheduling\States\AppointmentStatus;
use App\Domain\Scheduling\Support\BookingSettingsResolver;
use App\Models\Appointment;
use App\Models\BookableService;
use App\Models\Company;
use App\Models\WorkshopResource;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

final class SlotEngine
{
    public function __construct(private readonly AppointmentConflictChecker $conflictChecker) {}

    /**
     * @return list<array{
     *     starts_at: string,
     *     ends_at: string,
     *     resource_id: string,
     *     resource_name: string
     * }>
     */
    public function availableSlots(
        Company $company,
        BookableService $service,
        Carbon $from,
        Carbon $to,
    ): array {
        $settings = app(BookingSettingsResolver::class);
        $interval = $settings->forCompany($company)['slot_interval_minutes'];
        $openingHours = $settings->openingHours($company);
        $slotLength = $service->duration_minutes + $service->buffer_minutes;
        $leadTime = now()->addHours($service->lead_time_hours);

        $resources = WorkshopResource::query()
            ->where('active', true)
            ->when($service->resource_kind, fn ($q) => $q->where('kind', $service->resource_kind))
            ->orderBy('sort')
            ->get();

        if ($resources->isEmpty()) {
            return [];
        }

        $existing = Appointment::query()
            ->whereIn('resource_id', $resources->pluck('id'))
            ->whereIn('status', AppointmentStatus::blockingStatuses())
            ->where('starts_at', '<', $to)
            ->where('ends_at', '>', $from)
            ->get()
            ->groupBy('resource_id');

        $slots = [];
        $cursor = $from->copy()->startOfDay();
        $endDay = $to->copy()->endOfDay();

        while ($cursor->lte($endDay)) {
            $dayKey = strtolower($cursor->englishDayOfWeek);
            $dayKey = match ($dayKey) {
                'monday' => 'mon',
                'tuesday' => 'tue',
                'wednesday' => 'wed',
                'thursday' => 'thu',
                'friday' => 'fri',
                'saturday' => 'sat',
                'sunday' => 'sun',
                default => 'mon',
            };

            $hours = $openingHours[$dayKey] ?? null;

            if (is_array($hours) && count($hours) === 2) {
                $dayStart = $cursor->copy()->setTimeFromTimeString($hours[0]);
                $dayEnd = $cursor->copy()->setTimeFromTimeString($hours[1]);

                for ($slotStart = $dayStart->copy(); $slotStart->copy()->addMinutes($slotLength)->lte($dayEnd); $slotStart->addMinutes($interval)) {
                    $slotEnd = $slotStart->copy()->addMinutes($service->duration_minutes);

                    if ($slotStart->lt($leadTime) || $slotStart->lt($from) || $slotStart->gte($to)) {
                        continue;
                    }

                    foreach ($resources as $resource) {
                        if ($this->hasCapacity($resource, $slotStart, $slotEnd, $existing->get($resource->id, collect()))) {
                            $slots[] = [
                                'starts_at' => $slotStart->toIso8601String(),
                                'ends_at' => $slotEnd->toIso8601String(),
                                'resource_id' => $resource->id,
                                'resource_name' => $resource->name,
                            ];
                            break;
                        }
                    }
                }
            }

            $cursor->addDay();
        }

        return $slots;
    }

    /** @param Collection<int, Appointment> $appointments */
    private function hasCapacity(
        WorkshopResource $resource,
        Carbon $startsAt,
        Carbon $endsAt,
        Collection $appointments,
    ): bool {
        $capacity = max(1, (int) $resource->capacity);
        $overlaps = $appointments->filter(
            fn (Appointment $appointment): bool => $appointment->starts_at->lt($endsAt)
                && $appointment->ends_at->gt($startsAt),
        )->count();

        return $overlaps < $capacity;
    }
}
