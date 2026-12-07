<?php

namespace App\Domain\Inventory\Queries;

use App\Models\Part;
use App\Models\StockLevel;
use Illuminate\Support\Collection;

final class PurchaseSuggestionQuery
{
    /** @return list<array{supplier: array{id: string, name: string}|null, parts: list<array<string, mixed>>}> */
    public function groupedBySupplier(): array
    {
        $parts = Part::query()
            ->with('supplier')
            ->where('active', true)
            ->where('is_stocked', true)
            ->get()
            ->filter(function (Part $part): bool {
                $total = (float) StockLevel::query()->where('part_id', $part->id)->sum('qty');

                return $total < (float) $part->min_stock;
            });

        return $parts
            ->groupBy(fn (Part $part): string => $part->supplier_id ?? 'none')
            ->map(function (Collection $group, string $supplierKey): array {
                /** @var Part $first */
                $first = $group->first();

                return [
                    'supplier' => $first->supplier !== null
                        ? ['id' => $first->supplier->id, 'name' => $first->supplier->name]
                        : null,
                    'parts' => $group->map(function (Part $part): array {
                        $total = (float) StockLevel::query()->where('part_id', $part->id)->sum('qty');
                        $target = (float) ($part->target_stock ?? $part->min_stock);

                        return [
                            'id' => $part->id,
                            'sku' => $part->sku,
                            'name' => $part->name,
                            'current_qty' => $total,
                            'min_stock' => (float) $part->min_stock,
                            'suggested_qty' => max(0, $target - $total),
                        ];
                    })->values()->all(),
                ];
            })
            ->values()
            ->all();
    }
}
