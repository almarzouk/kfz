<?php

namespace App\Domain\People\Actions;

use App\Models\EmployeeProfile;
use App\Models\EmployeeQualification;

final class CreateEmployeeQualification
{
    /** @param array<string, mixed> $input */
    public function execute(EmployeeProfile $employee, array $input): EmployeeQualification
    {
        return EmployeeQualification::query()->create([
            'employee_id' => $employee->id,
            'type' => $input['type'],
            'label' => $input['label'],
            'issued_at' => $input['issued_at'] ?? null,
            'expires_at' => $input['expires_at'] ?? null,
            'document_media_id' => $input['document_media_id'] ?? null,
        ]);
    }
}
