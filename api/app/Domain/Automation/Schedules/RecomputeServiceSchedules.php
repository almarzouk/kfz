<?php

namespace App\Domain\Automation\Schedules;

use App\Models\Company;
use App\Models\ServiceRecord;
use App\Support\Tenancy\CurrentTenant;

final class RecomputeServiceSchedules
{
    public function __construct(private readonly RecomputeServiceSchedule $recomputeServiceSchedule) {}

    public function execute(?string $vehicleId = null): int
    {
        $updated = 0;
        $seen = [];

        $query = ServiceRecord::query()
            ->withoutGlobalScopes()
            ->orderBy('vehicle_id')
            ->orderBy('service_type')
            ->orderByDesc('performed_at')
            ->orderByDesc('created_at');

        if ($vehicleId !== null) {
            $query->where('vehicle_id', $vehicleId);
        }

        foreach ($query->get() as $record) {
            $key = $record->vehicle_id.':'.$record->service_type;

            if (isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;
            $this->recomputeForRecord($record);
            $updated++;
        }

        return $updated;
    }

    private function recomputeForRecord(ServiceRecord $record): void
    {
        if (CurrentTenant::checkSet()) {
            $this->recomputeServiceSchedule->forRecord($record);

            return;
        }

        $company = Company::query()->find($record->company_id);

        if ($company === null) {
            return;
        }

        CurrentTenant::set($company->id, $company);

        try {
            $this->recomputeServiceSchedule->forRecord($record);
        } finally {
            CurrentTenant::forget();
        }
    }
}
