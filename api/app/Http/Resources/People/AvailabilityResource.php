<?php

namespace App\Http\Resources\People;

use App\Domain\People\States\AvailabilityKind;
use App\Models\Availability;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Availability */
final class AvailabilityResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $kind = AvailabilityKind::tryFrom($this->kind);

        return [
            'id' => $this->id,
            'employee_id' => $this->employee_id,
            'employee_name' => $this->whenLoaded('employee', fn () => $this->employee?->displayName()),
            'employee_color' => $this->whenLoaded('employee', fn () => $this->employee?->color),
            'kind' => $this->kind,
            'kind_label' => $kind?->label(),
            'pattern' => $this->pattern,
            'starts_on' => $this->starts_on->toDateString(),
            'ends_on' => $this->ends_on->toDateString(),
            'approved_by' => $this->approved_by,
            'is_approved' => $this->isApproved(),
            'note' => $this->note,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
