<?php

namespace App\Domain\Vehicles;

use App\Http\Resources\WorkOrders\WorkOrderMediaPortalResource;
use App\Models\Vehicle;
use App\Models\WorkOrderMedia;
use Illuminate\Support\Collection;

final class VehicleTimelinePortalSerializer
{
    public function __construct(private readonly VehicleTimelineQuery $timelineQuery) {}

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function forVehicle(Vehicle $vehicle, int $limit = 50): Collection
    {
        return $this->timelineQuery
            ->forVehicle($vehicle, $limit)
            ->map(function (array $item): array {
                if ($item['type'] !== 'work_order') {
                    return $item;
                }

                $workOrderId = $item['meta']['work_order_id'] ?? null;

                if (! is_string($workOrderId)) {
                    return $item;
                }

                $photos = WorkOrderMedia::query()
                    ->where('work_order_id', $workOrderId)
                    ->shareable()
                    ->orderBy('created_at')
                    ->get();

                $item['summary'] = $this->customerFacingStatus($item['meta']['status'] ?? null);
                $item['meta']['photos'] = $photos
                    ->map(fn (WorkOrderMedia $photo): array => [
                        ...(new WorkOrderMediaPortalResource($photo))->resolve(),
                        'download_url' => url('/api/v1/portal/media/'.$photo->id),
                    ])
                    ->values()
                    ->all();

                return $item;
            })
            ->filter(fn (array $item): bool => $item['type'] !== 'document')
            ->values();
    }

    private function customerFacingStatus(mixed $status): ?string
    {
        if (! is_string($status) || $status === '') {
            return null;
        }

        return match ($status) {
            'anfrage', 'kva_erstellt', 'kva_versendet' => 'In Bearbeitung',
            'freigabe_erhalten', 'in_arbeit', 'qualitaetskontrolle' => 'In Arbeit',
            'abgeschlossen', 'abgeholt' => 'Abgeschlossen',
            'abgelehnt', 'storniert' => 'Abgelehnt',
            default => 'Aktualisiert',
        };
    }
}
