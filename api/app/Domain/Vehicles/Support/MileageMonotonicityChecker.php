<?php

namespace App\Domain\Vehicles\Support;

use App\Models\MileageLog;

final class MileageMonotonicityChecker
{
    /**
     * @return array{warning: string|null, previous_km: int|null}
     */
    public function check(string $vehicleId, int $km): array
    {
        $latest = MileageLog::query()
            ->where('vehicle_id', $vehicleId)
            ->orderByDesc('recorded_at')
            ->orderByDesc('created_at')
            ->first();

        if ($latest === null) {
            return [
                'warning' => null,
                'previous_km' => null,
            ];
        }

        if ($km < $latest->km) {
            return [
                'warning' => sprintf(
                    'Kilometerstand (%d km) liegt unter dem letzten Eintrag (%d km).',
                    $km,
                    $latest->km,
                ),
                'previous_km' => $latest->km,
            ];
        }

        return [
            'warning' => null,
            'previous_km' => $latest->km,
        ];
    }
}
