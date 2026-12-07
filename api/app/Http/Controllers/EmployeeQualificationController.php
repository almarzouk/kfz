<?php

namespace App\Http\Controllers;

use App\Domain\People\Actions\CreateEmployeeQualification;
use App\Domain\People\Actions\UpdateEmployeeQualification;
use App\Http\Resources\People\EmployeeQualificationResource;
use App\Models\EmployeeProfile;
use App\Models\EmployeeQualification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class EmployeeQualificationController extends Controller
{
    public function store(
        Request $request,
        EmployeeProfile $employeeProfile,
        CreateEmployeeQualification $createQualification,
    ): JsonResponse {
        $this->authorize('employees.manage');

        $validated = $request->validate([
            'type' => ['required', 'string', 'max:80'],
            'label' => ['required', 'string', 'max:160'],
            'issued_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after_or_equal:issued_at'],
            'document_media_id' => ['nullable', 'uuid'],
        ]);

        $qualification = $createQualification->execute($employeeProfile, $validated);

        return (new EmployeeQualificationResource($qualification))
            ->response()
            ->setStatusCode(201);
    }

    public function update(
        Request $request,
        EmployeeProfile $employeeProfile,
        EmployeeQualification $qualification,
        UpdateEmployeeQualification $updateQualification,
    ): EmployeeQualificationResource {
        $this->authorize('employees.manage');
        abort_unless($qualification->employee_id === $employeeProfile->id, 404);

        $validated = $request->validate([
            'type' => ['sometimes', 'string', 'max:80'],
            'label' => ['sometimes', 'string', 'max:160'],
            'issued_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date'],
            'document_media_id' => ['nullable', 'uuid'],
        ]);

        return new EmployeeQualificationResource(
            $updateQualification->execute($qualification, $validated),
        );
    }

    public function destroy(
        EmployeeProfile $employeeProfile,
        EmployeeQualification $qualification,
    ): JsonResponse {
        $this->authorize('employees.manage');
        abort_unless($qualification->employee_id === $employeeProfile->id, 404);

        $qualification->delete();

        return response()->json(null, 204);
    }
}
