<?php

namespace App\Http\Resources\People;

use App\Models\EmployeeQualification;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin EmployeeQualification */
final class EmployeeQualificationResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $daysUntilExpiry = $this->daysUntilExpiry();

        return [
            'id' => $this->id,
            'employee_id' => $this->employee_id,
            'type' => $this->type,
            'label' => $this->label,
            'issued_at' => $this->issued_at?->toDateString(),
            'expires_at' => $this->expires_at?->toDateString(),
            'days_until_expiry' => $daysUntilExpiry,
            'expiry_status' => $this->resolveExpiryStatus($daysUntilExpiry),
            'document_media_id' => $this->document_media_id,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }

    private function resolveExpiryStatus(?int $daysUntilExpiry): ?string
    {
        if ($daysUntilExpiry === null) {
            return null;
        }

        if ($daysUntilExpiry < 0) {
            return 'expired';
        }

        if ($daysUntilExpiry <= 14) {
            return 'critical';
        }

        if ($daysUntilExpiry <= 60) {
            return 'warning';
        }

        return 'ok';
    }
}
