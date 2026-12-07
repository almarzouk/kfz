<?php

namespace App\Domain\Inventory\Actions;

use App\Domain\Inventory\Events\StockBelowMinimum;
use App\Models\Part;
use App\Models\StockLevel;

final class CheckStockMinimumAlert
{
    public function evaluate(Part $part): void
    {
        if (! $part->is_stocked) {
            return;
        }

        $totalQty = (float) StockLevel::query()
            ->where('part_id', $part->id)
            ->sum('qty');

        $minStock = (float) $part->min_stock;
        $isBelow = $totalQty < $minStock;

        if ($isBelow && ! $part->below_minimum_alerted) {
            $part->update(['below_minimum_alerted' => true]);
            StockBelowMinimum::dispatch($part->fresh());
        }

        if (! $isBelow && $part->below_minimum_alerted) {
            $part->update(['below_minimum_alerted' => false]);
        }
    }
}
