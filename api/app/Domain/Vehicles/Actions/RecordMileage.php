<?php

namespace App\Domain\Vehicles\Actions;

use App\Domain\Vehicles\Support\MileageMonotonicityChecker;
use App\Models\MileageLog;
use App\Models\User;
use App\Models\Vehicle;

final class RecordMileage
{
    public function __construct(private MileageMonotonicityChecker $monotonicityChecker) {}

    /**
     * @return array{log: MileageLog, warning: string|null}
     */
    public function execute(
        Vehicle $vehicle,
        int $km,
        string $source,
        ?User $actor = null,
        ?\DateTimeInterface $recordedAt = null,
    ): array {
        $check = $this->monotonicityChecker->check($vehicle->id, $km);

        $log = MileageLog::query()->create([
            'vehicle_id' => $vehicle->id,
            'km' => $km,
            'recorded_at' => $recordedAt ?? now(),
            'source' => $source,
            'recorded_by' => $actor?->id,
        ]);

        return [
            'log' => $log,
            'warning' => $check['warning'],
        ];
    }
}
