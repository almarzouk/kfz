<?php

namespace App\Domain\Automation\Schedules;

use App\Domain\Automation\Events\ServiceRecorded;
use App\Models\ServiceRecord;
use App\Models\WorkOrder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

final class RecordServiceRecords
{
    /**
     * @param  list<string>  $serviceTypes
     * @return list<ServiceRecord>
     */
    public function execute(
        WorkOrder $workOrder,
        array $serviceTypes,
        ?Carbon $performedAt = null,
        ?int $mileageKm = null,
    ): array {
        $performedAt ??= $workOrder->completed_at?->copy()->startOfDay() ?? now()->startOfDay();
        $records = [];

        DB::transaction(function () use ($workOrder, $serviceTypes, $performedAt, $mileageKm, &$records): void {
            foreach (array_values(array_unique($serviceTypes)) as $serviceType) {
                if (! in_array($serviceType, ServiceType::values(), true)) {
                    continue;
                }

                $record = ServiceRecord::query()->create([
                    'vehicle_id' => $workOrder->vehicle_id,
                    'customer_id' => $workOrder->customer_id,
                    'service_type' => $serviceType,
                    'performed_at' => $performedAt->toDateString(),
                    'mileage_km' => $mileageKm,
                    'details' => [],
                    'work_order_id' => $workOrder->id,
                    'source' => ServiceRecord::SOURCE_WORK_ORDER,
                ]);

                ServiceRecorded::dispatch($record);
                $records[] = $record;
            }
        });

        return $records;
    }
}
