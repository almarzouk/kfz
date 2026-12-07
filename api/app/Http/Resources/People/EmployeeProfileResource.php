<?php

namespace App\Http\Resources\People;

use App\Models\EmployeeProfile;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin EmployeeProfile */
final class EmployeeProfileResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'user_name' => $this->whenLoaded('user', fn () => $this->user?->name),
            'user_email' => $this->whenLoaded('user', fn () => $this->user?->email),
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'phone' => $this->phone,
            'address' => $this->address,
            'display_name' => $this->displayName(),
            'employment_start' => $this->employment_start?->toDateString(),
            'weekly_hours' => $this->weekly_hours !== null ? (float) $this->weekly_hours : null,
            'hourly_cost_cents' => $this->hourly_cost_cents,
            'hourly_bill_cents' => $this->hourly_bill_cents,
            'has_pin' => $this->kiosk_pin_hash !== null,
            'has_badge' => $this->badge_token !== null,
            'color' => $this->color,
            'active' => $this->active,
            'qualifications' => EmployeeQualificationResource::collection(
                $this->whenLoaded('qualifications'),
            ),
            'availabilities' => AvailabilityResource::collection(
                $this->whenLoaded('availabilities'),
            ),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
