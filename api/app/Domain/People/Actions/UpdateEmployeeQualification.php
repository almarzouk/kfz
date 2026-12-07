<?php

namespace App\Domain\People\Actions;

use App\Models\EmployeeQualification;

final class UpdateEmployeeQualification
{
    /** @param array<string, mixed> $input */
    public function execute(EmployeeQualification $qualification, array $input): EmployeeQualification
    {
        $qualification->fill([
            'type' => $input['type'] ?? $qualification->type,
            'label' => $input['label'] ?? $qualification->label,
            'issued_at' => $input['issued_at'] ?? $qualification->issued_at,
            'expires_at' => $input['expires_at'] ?? $qualification->expires_at,
            'document_media_id' => $input['document_media_id'] ?? $qualification->document_media_id,
        ]);
        $qualification->save();

        return $qualification;
    }
}
