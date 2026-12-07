<?php

namespace App\Http\Resources\Inspections;

use App\Domain\Crm\Support\CustomerDisplayName;
use App\Domain\Inspections\States\InspectionReportStatus;
use App\Models\InspectionReport;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin InspectionReport */
final class InspectionReportResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $status = InspectionReportStatus::tryFrom($this->status);

        return [
            'id' => $this->id,
            'status' => $this->status,
            'status_label' => $status?->label(),
            'work_order_id' => $this->work_order_id,
            'work_order_number' => $this->whenLoaded('workOrder', fn () => $this->workOrder?->number),
            'vehicle_id' => $this->vehicle_id,
            'vehicle_plate' => $this->whenLoaded('vehicle', fn () => $this->vehicle?->plate),
            'customer_id' => $this->customer_id,
            'customer_display_name' => $this->whenLoaded(
                'customer',
                fn () => $this->customer ? CustomerDisplayName::for($this->customer) : null,
            ),
            'performed_by' => $this->performed_by,
            'mileage_km' => $this->mileage_km,
            'fuel_level' => $this->fuel_level,
            'warning_lights' => $this->warning_lights ?? [],
            'damages' => $this->damages ?? [],
            'checklist' => $this->checklist ?? [],
            'valuables_confirmed' => $this->valuables_confirmed,
            'loaner' => $this->loaner,
            'wishes' => $this->wishes,
            'signature_document_id' => $this->signature_document_id,
            'pdf_document_id' => $this->pdf_document_id,
            'signed_at' => $this->signed_at?->toIso8601String(),
            'completed_at' => $this->completed_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
