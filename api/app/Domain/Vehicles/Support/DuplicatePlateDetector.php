<?php

namespace App\Domain\Vehicles\Support;

use App\Models\Vehicle;
use Illuminate\Support\Collection;

final class DuplicatePlateDetector
{
    public function __construct(private PlateNormalizer $normalizer) {}

    /** @return Collection<int, Vehicle> */
    public function findActiveByPlate(?string $plate, ?string $excludeVehicleId = null): Collection
    {
        $normalized = $this->normalizer->normalize($plate);

        if ($normalized === null) {
            return collect();
        }

        $query = Vehicle::query()
            ->where('status', 'active')
            ->whereRaw(
                "upper(replace(replace(replace(replace(replace(plate, ' ', ''), '-', ''), 'Ä', 'AE'), 'Ö', 'OE'), 'Ü', 'UE')) = ?",
                [$normalized],
            );

        if ($excludeVehicleId !== null) {
            $query->where('id', '!=', $excludeVehicleId);
        }

        return $query->get();
    }
}
