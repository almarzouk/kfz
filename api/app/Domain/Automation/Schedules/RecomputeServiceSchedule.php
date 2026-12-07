<?php

namespace App\Domain\Automation\Schedules;

use App\Models\ServiceRecord;
use App\Models\ServiceSchedule;
use App\Models\Vehicle;

final class RecomputeServiceSchedule
{
    public function __construct(
        private readonly KmPerDayForecaster $kmPerDayForecaster,
        private readonly ServiceScheduleCalculator $calculator,
    ) {}

    public function forRecord(ServiceRecord $record): ServiceSchedule
    {
        $vehicle = Vehicle::query()->findOrFail($record->vehicle_id);
        $type = ServiceType::from($record->service_type);
        $intervals = DefaultServiceIntervals::for($type);
        $kmPerDay = $this->kmPerDayForecaster->forecast($vehicle, $record->performed_at);
        $computed = $this->calculator->compute(
            $type,
            $record->performed_at,
            $record->mileage_km,
            $kmPerDay,
        );

        return ServiceSchedule::query()->updateOrCreate(
            [
                'vehicle_id' => $vehicle->id,
                'service_type' => $record->service_type,
            ],
            [
                'company_id' => $record->company_id,
                'last_done_at' => $record->performed_at->toDateString(),
                'last_done_km' => $record->mileage_km,
                'interval_months' => $intervals['interval_months'],
                'interval_km' => $intervals['interval_km'],
                'next_due_at' => $computed['next_due_at']?->toDateString(),
                'next_due_km' => $computed['next_due_km'],
                'forecast_km_per_day' => $computed['forecast_km_per_day'],
                'source' => ServiceSchedule::SOURCE_DEFAULT,
            ],
        );
    }
}
