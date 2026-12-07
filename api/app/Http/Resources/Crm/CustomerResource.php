<?php

namespace App\Http\Resources\Crm;

use App\Domain\Crm\Support\CustomerDisplayName;
use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Customer */
class CustomerResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'display_name' => CustomerDisplayName::for($this->resource),
            'salutation' => $this->salutation,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'company_name' => $this->company_name,
            'contact_person' => $this->contact_person,
            'email' => $this->email,
            'phone' => $this->phone,
            'mobile' => $this->mobile,
            'address' => $this->address,
            'preferred_channel' => $this->preferred_channel,
            'tags' => $this->tags ?? [],
            'notes' => $this->notes,
            'source' => $this->source,
            'portal_invited_at' => $this->portal_invited_at?->toIso8601String(),
            'archived_at' => $this->archived_at?->toIso8601String(),
            'deleted_at' => $this->deleted_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'vehicles_count' => $this->whenCounted('vehicles'),
            'work_orders_count' => $this->whenCounted('workOrders'),
        ];
    }
}
