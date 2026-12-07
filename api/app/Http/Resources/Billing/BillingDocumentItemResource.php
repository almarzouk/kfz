<?php

namespace App\Http\Resources\Billing;

use App\Models\BillingDocument;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin BillingDocument */
class BillingDocumentItemResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'position' => $this->position,
            'type' => $this->type,
            'title' => $this->title,
            'description' => $this->description,
            'qty' => $this->qty,
            'unit' => $this->unit,
            'unit_price_cents' => $this->unit_price_cents,
            'vat_rate' => $this->vat_rate,
            'discount_percent' => $this->discount_percent,
            'source_item_id' => $this->source_item_id,
        ];
    }
}
