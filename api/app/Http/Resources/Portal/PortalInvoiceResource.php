<?php

namespace App\Http\Resources\Portal;

use App\Domain\Billing\States\BillingDocumentStatus;
use App\Domain\Billing\States\BillingDocumentType;
use App\Models\BillingDocument;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin BillingDocument */
class PortalInvoiceResource extends JsonResource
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
            'issue_date' => $this->issue_date?->toDateString(),
            'due_date' => $this->due_date?->toDateString(),
            'totals' => $this->totals,
            'vehicle' => $this->whenLoaded('vehicle', fn () => [
                'plate' => $this->vehicle?->plate,
            ]),
            'has_pdf' => $this->pdf_media_id !== null,
        ];
    }
}
