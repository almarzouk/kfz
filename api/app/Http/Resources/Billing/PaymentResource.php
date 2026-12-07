<?php

namespace App\Http\Resources\Billing;

use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Payment */
class PaymentResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'document_id' => $this->document_id,
            'method' => $this->method,
            'amount_cents' => $this->amount_cents,
            'paid_at' => $this->paid_at?->toDateString(),
            'reference' => $this->reference,
            'recorded_by' => $this->recorded_by,
            'created_at' => $this->created_at?->toIso8601String(),
            'document' => new BillingDocumentResource($this->whenLoaded('document')),
        ];
    }
}
