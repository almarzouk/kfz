<?php

namespace App\Domain\Automation\Schedules;

use App\Models\MileageLog;
use App\Models\Vehicle;
use Illuminate\Support\Carbon;

final class KmPerDayForecaster
{
    public function forecast(Vehicle $vehicle, ?Carbon $asOf = null): float
    {
        $asOf ??= now();
        $asOfEnd = $asOf->copy()->endOfDay();
        $logs = MileageLog::query()
            ->where('vehicle_id', $vehicle->id)
            ->where('recorded_at', '<=', $asOfEnd)
            ->orderByDesc('recorded_at')
            ->limit(2)
            ->get();

        if ($logs->count() < 2) {
            return DefaultServiceIntervals::DEFAULT_KM_PER_DAY;
        }

        $latest = $logs->first();
        $previous = $logs->last();

        if ($latest === null || $previous === null) {
            return DefaultServiceIntervals::DEFAULT_KM_PER_DAY;
        }

        $kmDelta = $latest->km - $previous->km;
        $days = max(1, (int) $previous->recorded_at->diffInDays($latest->recorded_at));

        if ($kmDelta <= 0) {
            return DefaultServiceIntervals::DEFAULT_KM_PER_DAY;
        }

        return round($kmDelta / $days, 2);
    }
}
