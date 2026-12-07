<?php

namespace App\Domain\Vehicles;

use App\Domain\Automation\Schedules\ServiceType;
use App\Models\MileageLog;
use App\Models\ServiceRecord;
use App\Models\Vehicle;
use App\Models\VehicleDocument;
use App\Models\WorkOrder;
use DateTimeInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

final class VehicleTimelineQuery
{
    /**
     * @return Collection<int, array{
     *     id: string,
     *     type: string,
     *     icon: string,
     *     occurred_at: string,
     *     title: string,
     *     summary: string|null,
     *     meta: array<string, mixed>
     * }>
     */
    public function forVehicle(Vehicle $vehicle, int $limit = 50): Collection
    {
        /** @var Collection<int, array{id: string, type: string, icon: string, occurred_at: string, title: string, summary: string|null, meta: array<string, mixed>}> $items */
        $items = collect();

        foreach (MileageLog::query()
            ->where('vehicle_id', $vehicle->id)
            ->orderByDesc('recorded_at')
            ->limit($limit)
            ->get() as $log) {
            $items->push($this->mileageItem($log));
        }

        foreach (WorkOrder::query()
            ->where('vehicle_id', $vehicle->id)
            ->orderByDesc('created_at')
            ->limit($limit)
            ->get() as $order) {
            $items->push($this->workOrderItem($order));
        }

        foreach (VehicleDocument::query()
            ->where('vehicle_id', $vehicle->id)
            ->orderByDesc('created_at')
            ->limit($limit)
            ->get() as $document) {
            $items->push($this->documentItem($document));
        }

        foreach (ServiceRecord::query()
            ->where('vehicle_id', $vehicle->id)
            ->orderByDesc('performed_at')
            ->limit($limit)
            ->get() as $record) {
            $items->push($this->serviceRecordItem($record));
        }

        return $items
            ->sortByDesc('occurred_at')
            ->values()
            ->take($limit)
            ->values();
    }

    /**
     * @return array{id: string, type: string, icon: string, occurred_at: string, title: string, summary: string|null, meta: array<string, mixed>}
     */
    private function mileageItem(MileageLog $log): array
    {
        return [
            'id' => 'mileage:'.$log->id,
            'type' => 'mileage',
            'icon' => 'gauge',
            'occurred_at' => $this->isoTimestamp($log->recorded_at),
            'title' => 'Kilometerstand erfasst',
            'summary' => number_format($log->km, 0, ',', '.').' km',
            'meta' => [
                'km' => $log->km,
                'source' => $log->source,
            ],
        ];
    }

    /**
     * @return array{id: string, type: string, icon: string, occurred_at: string, title: string, summary: string|null, meta: array<string, mixed>}
     */
    private function workOrderItem(WorkOrder $order): array
    {
        return [
            'id' => 'work_order:'.$order->id,
            'type' => 'work_order',
            'icon' => 'clipboard-list',
            'occurred_at' => $this->isoTimestamp($order->created_at),
            'title' => 'Auftrag '.$order->number,
            'summary' => 'Status: '.$order->status,
            'meta' => [
                'work_order_id' => $order->id,
                'number' => $order->number,
                'status' => $order->status,
            ],
        ];
    }

    /**
     * @return array{id: string, type: string, icon: string, occurred_at: string, title: string, summary: string|null, meta: array<string, mixed>}
     */
    private function documentItem(VehicleDocument $document): array
    {
        return [
            'id' => 'document:'.$document->id,
            'type' => 'document',
            'icon' => 'file-text',
            'occurred_at' => $this->isoTimestamp($document->created_at),
            'title' => 'Dokument: '.$document->title,
            'summary' => $document->original_filename,
            'meta' => [
                'document_id' => $document->id,
                'category' => $document->category,
                'mime_type' => $document->mime_type,
            ],
        ];
    }

    /**
     * @return array{id: string, type: string, icon: string, occurred_at: string, title: string, summary: string|null, meta: array<string, mixed>}
     */
    private function serviceRecordItem(ServiceRecord $record): array
    {
        $type = ServiceType::tryFrom($record->service_type);
        $label = $type?->label() ?? $record->service_type;

        return [
            'id' => 'service_record:'.$record->id,
            'type' => 'service_record',
            'icon' => 'wrench',
            'occurred_at' => $this->isoTimestamp($record->performed_at),
            'title' => $label,
            'summary' => $record->mileage_km !== null
                ? number_format($record->mileage_km, 0, ',', '.').' km'
                : null,
            'meta' => [
                'service_record_id' => $record->id,
                'service_type' => $record->service_type,
                'work_order_id' => $record->work_order_id,
            ],
        ];
    }

    private function isoTimestamp(?DateTimeInterface $value): string
    {
        if ($value instanceof Carbon) {
            return $value->toIso8601String();
        }

        return now()->toIso8601String();
    }
}
