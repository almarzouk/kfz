<?php

namespace App\Domain\TireStorage\Actions;

use App\Domain\Automation\Schedules\ServiceType;
use App\Models\ServiceRecord;
use App\Models\TireStorage;
use App\Models\WorkOrder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

final class RetrieveTireSet
{
    /**
     * @param array{
     *     retrieved_at?: string|null,
     *     work_order_id?: string|null,
     *     create_service_record?: bool
     * } $options
     */
    public function execute(TireStorage $storage, array $options = []): TireStorage
    {
        if (! $storage->isStored()) {
            throw new ConflictHttpException('Reifensatz wurde bereits ausgelagert.');
        }

        return DB::transaction(function () use ($storage, $options): TireStorage {
            $retrievedAt = isset($options['retrieved_at'])
                ? Carbon::parse($options['retrieved_at'])
                : now();

            $storage->update([
                'retrieved_at' => $retrievedAt->toDateString(),
                'work_order_id' => $options['work_order_id'] ?? $storage->work_order_id,
            ]);

            if ($options['create_service_record'] ?? true) {
                $workOrderId = $options['work_order_id'] ?? $storage->work_order_id;
                $workOrder = $workOrderId ? WorkOrder::query()->find($workOrderId) : null;

                ServiceRecord::query()->create([
                    'vehicle_id' => $storage->vehicle_id,
                    'customer_id' => $storage->customer_id,
                    'service_type' => ServiceType::TireChange->value,
                    'performed_at' => $retrievedAt->toDateString(),
                    'details' => [
                        'tire_storage_id' => $storage->id,
                        'season' => $storage->season,
                        'action' => 'auslagern',
                    ],
                    'work_order_id' => $workOrder?->id,
                    'source' => ServiceRecord::SOURCE_WORK_ORDER,
                ]);
            }

            return $storage->fresh(['customer', 'vehicle']);
        });
    }
}
