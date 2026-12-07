<?php

namespace App\Http\Resources\Crm;

use App\Models\CustomerConsent;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin CustomerConsent */
class CustomerConsentResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'channel' => $this->channel,
            'granted' => $this->granted,
            'source' => $this->source,
            'proof' => $this->proof,
            'changed_by_type' => $this->changed_by_type,
            'changed_by_id' => $this->changed_by_id,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
