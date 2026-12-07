<?php

namespace App\Domain\Inventory\Actions;

use App\Models\StockLevel;
use App\Models\StockMovement;

final class VerifyStockLedger
{
    /** @return list<array{part_id: string, location_id: string, cached: float, ledger: float}> */
    public function drift(): array
    {
        $drifts = [];

        foreach (StockLevel::query()->get() as $level) {
            $ledgerSum = (float) StockMovement::query()
                ->where('part_id', $level->part_id)
                ->where('location_id', $level->location_id)
                ->sum('qty');

            if ((float) $level->qty !== $ledgerSum) {
                $drifts[] = [
                    'part_id' => $level->part_id,
                    'location_id' => $level->location_id,
                    'cached' => (float) $level->qty,
                    'ledger' => $ledgerSum,
                ];
            }
        }

        return $drifts;
    }

    public function isHealthy(): bool
    {
        return $this->drift() === [];
    }
}
