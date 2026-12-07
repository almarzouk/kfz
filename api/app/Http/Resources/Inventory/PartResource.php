<?php

namespace App\Http\Resources\Inventory;

use App\Models\Part;
use App\Models\StockLevel;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Part */
final class PartResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $totalQty = (float) StockLevel::query()->where('part_id', $this->id)->sum('qty');

        return [
            'id' => $this->id,
            'sku' => $this->sku,
            'name' => $this->name,
            'category' => $this->category,
            'ean' => $this->ean,
            'unit' => $this->unit,
            'purchase_price_cents' => $this->purchase_price_cents,
            'sale_price_cents' => $this->sale_price_cents,
            'min_stock' => (float) $this->min_stock,
            'target_stock' => $this->target_stock !== null ? (float) $this->target_stock : null,
            'total_qty' => $totalQty,
            'below_minimum' => $totalQty < (float) $this->min_stock,
            'is_stocked' => $this->is_stocked,
            'active' => $this->active,
            'supplier' => $this->supplier ? [
                'id' => $this->supplier->id,
                'name' => $this->supplier->name,
            ] : null,
            'default_location' => $this->defaultLocation ? [
                'id' => $this->defaultLocation->id,
                'code' => $this->defaultLocation->code,
            ] : null,
        ];
    }
}
