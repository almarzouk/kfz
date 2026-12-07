<?php

namespace App\Http\Resources\Billing;

use App\Domain\Billing\States\BillingDocumentStatus;
use App\Domain\Billing\States\BillingDocumentType;
use App\Domain\Crm\Support\CustomerDisplayName;
use App\Models\BillingDocument;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin BillingDocument */
class BillingDocumentResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $type = $this->type instanceof BillingDocumentType
            ? $this->type
            : BillingDocumentType::tryFrom((string) $this->type);

        $status = $this->status instanceof BillingDocumentStatus
            ? $this->status
            : BillingDocumentStatus::tryFrom((string) $this->status);

        return [
            'id' => $this->id,
            'type' => $type?->value ?? $this->type,
            'number' => $this->number,
            'status' => $status?->value ?? $this->status,
            'customer_id' => $this->customer_id,
            'vehicle_id' => $this->vehicle_id,
            'work_order_id' => $this->work_order_id,
            'related_document_id' => $this->related_document_id,
            'customer_snapshot' => $this->customer_snapshot,
            'vehicle_snapshot' => $this->vehicle_snapshot,
            'issue_date' => $this->issue_date?->toDateString(),
            'service_date' => $this->service_date?->toDateString(),
            'due_date' => $this->due_date?->toDateString(),
            'valid_until' => $this->valid_until?->toDateString(),
            'totals' => $this->totals,
            'payment_terms' => $this->payment_terms,
            'footer_text' => $this->footer_text,
            'dunning_level' => $this->dunning_level,
            'dunning_fee_cents' => $this->dunning_fee_cents,
            'integrity_hash' => $this->when($this->isFinalized(), $this->integrity_hash),
            'finalized_at' => $this->finalized_at?->toIso8601String(),
            'finalized_by' => $this->finalized_by,
            'sent_at' => $this->sent_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'customer' => $this->whenLoaded('customer', fn () => [
                'id' => $this->customer?->id,
                'display_name' => $this->customer ? CustomerDisplayName::for($this->customer) : null,
            ]),
            'vehicle' => $this->whenLoaded('vehicle', fn () => [
                'id' => $this->vehicle?->id,
                'plate' => $this->vehicle?->plate,
            ]),
            'work_order' => $this->whenLoaded('workOrder', fn () => [
                'id' => $this->workOrder?->id,
                'number' => $this->workOrder?->number,
            ]),
            'items' => BillingDocumentItemResource::collection(
                $this->whenLoaded('items'),
            ),
            'related_document' => new self($this->whenLoaded('relatedDocument')),
        ];
    }
}
