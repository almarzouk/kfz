<?php

namespace App\Domain\Inspections\Actions;

use App\Domain\Inspections\Exceptions\InspectionReportCompletedException;
use App\Domain\Inspections\Media\StoreInspectionDocument;
use App\Domain\Inspections\Support\DamageCoordinateValidator;
use App\Models\InspectionReport;
use App\Models\User;

final class UpdateInspectionReport
{
    public function __construct(
        private readonly DamageCoordinateValidator $damageValidator,
        private readonly StoreInspectionDocument $storeInspectionDocument,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public function execute(InspectionReport $report, array $payload, ?User $actor = null): InspectionReport
    {
        if ($report->isCompleted()) {
            throw InspectionReportCompletedException::cannotModify();
        }

        $attributes = [];

        foreach ([
            'mileage_km',
            'fuel_level',
            'warning_lights',
            'checklist',
            'valuables_confirmed',
            'loaner',
            'wishes',
            'work_order_id',
        ] as $field) {
            if (array_key_exists($field, $payload)) {
                $attributes[$field] = $payload[$field];
            }
        }

        if (array_key_exists('damages', $payload)) {
            $attributes['damages'] = $this->damageValidator->validate($payload['damages']);
        }

        if (array_key_exists('signature_data', $payload) && is_string($payload['signature_data']) && $payload['signature_data'] !== '') {
            $pngBytes = $this->decodeSignature($payload['signature_data']);
            $vehicle = $report->vehicle()->firstOrFail();
            $signatureDocument = $this->storeInspectionDocument->storeSignature($vehicle, $pngBytes, $actor);
            $attributes['signature_document_id'] = $signatureDocument->id;
            $attributes['signed_at'] = now();
        }

        if ($attributes !== []) {
            $report->update($attributes);
        }

        return $report->refresh();
    }

    private function decodeSignature(string $signatureData): string
    {
        $payload = $signatureData;

        if (str_contains($payload, ',')) {
            $payload = (string) substr($payload, (int) strpos($payload, ',') + 1);
        }

        $decoded = base64_decode($payload, true);

        if ($decoded === false || $decoded === '') {
            abort(422, 'Unterschrift konnte nicht gelesen werden.');
        }

        return $decoded;
    }
}
