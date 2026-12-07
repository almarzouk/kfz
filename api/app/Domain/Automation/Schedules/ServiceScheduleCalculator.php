<?php

namespace App\Domain\Automation\Schedules;

use Illuminate\Support\Carbon;

final class ServiceScheduleCalculator
{
    public function __construct(private readonly KmPerDayForecaster $kmPerDayForecaster) {}

    /**
     * @return array{
     *     next_due_at: Carbon|null,
     *     next_due_km: int|null,
     *     forecast_km_per_day: float
     * }
     */
    public function compute(
        ServiceType $type,
        Carbon $lastDoneAt,
        ?int $lastDoneKm,
        float $kmPerDay,
    ): array {
        $intervals = DefaultServiceIntervals::for($type);
        $timeDue = $intervals['interval_months'] !== null
            ? $lastDoneAt->copy()->addMonths($intervals['interval_months'])
            : null;

        $nextDueKm = null;
        $kmDueDate = null;

        if ($intervals['interval_km'] !== null && $lastDoneKm !== null) {
            $nextDueKm = $lastDoneKm + $intervals['interval_km'];
            $kmRemaining = max(0, $nextDueKm - $lastDoneKm);
            $daysUntilKmDue = (int) ceil($kmRemaining / max(0.01, $kmPerDay));
            $kmDueDate = $lastDoneAt->copy()->addDays($daysUntilKmDue);
        }

        $nextDueAt = $this->earliestDate($timeDue, $kmDueDate);

        return [
            'next_due_at' => $nextDueAt,
            'next_due_km' => $nextDueKm,
            'forecast_km_per_day' => $kmPerDay,
        ];
    }

    private function earliestDate(?Carbon $first, ?Carbon $second): ?Carbon
    {
        if ($first === null) {
            return $second?->copy();
        }

        if ($second === null) {
            return $first->copy();
        }

        return $first->lessThanOrEqualTo($second) ? $first->copy() : $second->copy();
    }
}
