<?php

namespace App\Domain\Vehicles\Actions;

use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleOwnershipTransfer;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class TransferVehicle
{
    /**
     * @return array{vehicle: Vehicle, transfer: VehicleOwnershipTransfer}
     */
    public function execute(
        Vehicle $vehicle,
        string $toCustomerId,
        ?User $actor = null,
        ?string $notes = null,
    ): array {
        if ($vehicle->customer_id === $toCustomerId) {
            throw new RuntimeException('Vehicle is already assigned to this customer.');
        }

        return DB::transaction(function () use ($vehicle, $toCustomerId, $actor, $notes): array {
            $transfer = VehicleOwnershipTransfer::query()->create([
                'vehicle_id' => $vehicle->id,
                'from_customer_id' => $vehicle->customer_id,
                'to_customer_id' => $toCustomerId,
                'transferred_by' => $actor?->id,
                'transferred_at' => now(),
                'notes' => $notes,
            ]);

            $vehicle->update(['customer_id' => $toCustomerId]);

            return [
                'vehicle' => $vehicle->fresh() ?? $vehicle,
                'transfer' => $transfer,
            ];
        });
    }
}
