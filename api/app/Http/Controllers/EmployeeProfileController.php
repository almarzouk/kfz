<?php

namespace App\Http\Controllers;

use App\Domain\People\Actions\CreateEmployeeProfile;
use App\Domain\People\Actions\IssueEmployeeBadge;
use App\Domain\People\Actions\SetEmployeePin;
use App\Domain\People\Actions\UpdateEmployeeProfile;
use App\Domain\People\Pdf\RenderEmployeeBadge;
use App\Http\Resources\People\EmployeeProfileResource;
use App\Models\EmployeeProfile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class EmployeeProfileController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('employees.view');

        $validated = $request->validate([
            'q' => ['sometimes', 'string', 'max:120'],
            'active' => ['sometimes', 'boolean'],
        ]);

        $query = EmployeeProfile::query()
            ->with(['user', 'qualifications'])
            ->orderBy('last_name')
            ->orderBy('first_name');

        if (isset($validated['active'])) {
            $query->where('active', filter_var($validated['active'], FILTER_VALIDATE_BOOLEAN));
        }

        if (isset($validated['q']) && $validated['q'] !== '') {
            $needle = '%'.strtolower($validated['q']).'%';
            $query->where(function ($builder) use ($needle): void {
                $builder
                    ->whereRaw('LOWER(first_name) LIKE ?', [$needle])
                    ->orWhereRaw('LOWER(last_name) LIKE ?', [$needle]);
            });
        }

        return EmployeeProfileResource::collection($query->get());
    }

    public function show(EmployeeProfile $employeeProfile): EmployeeProfileResource
    {
        $this->authorize('employees.view');

        $employeeProfile->load(['user', 'qualifications', 'availabilities.employee']);

        return new EmployeeProfileResource($employeeProfile);
    }

    public function store(Request $request, CreateEmployeeProfile $createEmployee): JsonResponse
    {
        $this->authorize('employees.manage');

        $validated = $request->validate([
            'user_id' => ['nullable', 'uuid', 'exists:users,id'],
            'first_name' => ['required', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'phone' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'array'],
            'address.street' => ['nullable', 'string', 'max:120'],
            'address.postal_code' => ['nullable', 'string', 'max:16'],
            'address.city' => ['nullable', 'string', 'max:80'],
            'employment_start' => ['nullable', 'date'],
            'weekly_hours' => ['nullable', 'numeric', 'min:0', 'max:80'],
            'hourly_cost_cents' => ['nullable', 'integer', 'min:0'],
            'hourly_bill_cents' => ['nullable', 'integer', 'min:0'],
            'color' => ['nullable', 'string', 'max:16'],
            'active' => ['sometimes', 'boolean'],
            'pin' => ['nullable', 'string', 'regex:/^\d{4,6}$/'],
            'account' => ['nullable', 'array'],
            'account.email' => ['required_with:account.password', 'nullable', 'email', 'max:255', 'unique:users,email'],
            'account.password' => ['required_with:account.email', 'nullable', 'string', 'min:8', 'max:128'],
            'account.role' => ['nullable', 'string', Rule::in(['manager', 'service_advisor', 'mechanic', 'office'])],
        ]);

        $employee = $createEmployee->execute($validated);
        $employee->load(['user', 'qualifications']);

        return (new EmployeeProfileResource($employee))
            ->response()
            ->setStatusCode(201);
    }

    public function update(
        Request $request,
        EmployeeProfile $employeeProfile,
        UpdateEmployeeProfile $updateEmployee,
    ): EmployeeProfileResource {
        $this->authorize('employees.manage');

        $validated = $request->validate([
            'user_id' => ['nullable', 'uuid', 'exists:users,id'],
            'first_name' => ['sometimes', 'string', 'max:80'],
            'last_name' => ['sometimes', 'string', 'max:80'],
            'phone' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'array'],
            'address.street' => ['nullable', 'string', 'max:120'],
            'address.postal_code' => ['nullable', 'string', 'max:16'],
            'address.city' => ['nullable', 'string', 'max:80'],
            'employment_start' => ['nullable', 'date'],
            'weekly_hours' => ['nullable', 'numeric', 'min:0', 'max:80'],
            'hourly_cost_cents' => ['nullable', 'integer', 'min:0'],
            'hourly_bill_cents' => ['nullable', 'integer', 'min:0'],
            'color' => ['nullable', 'string', 'max:16'],
            'active' => ['sometimes', 'boolean'],
        ]);

        $employee = $updateEmployee->execute($employeeProfile, $validated);
        $employee->load(['user', 'qualifications']);

        return new EmployeeProfileResource($employee);
    }

    public function setPin(
        Request $request,
        EmployeeProfile $employeeProfile,
        SetEmployeePin $setEmployeePin,
    ): EmployeeProfileResource {
        $this->authorize('employees.manage');

        $validated = $request->validate([
            'pin' => ['required', 'string', 'regex:/^\d{4,6}$/'],
        ]);

        $employee = $setEmployeePin->execute($employeeProfile, $validated['pin']);

        return new EmployeeProfileResource($employee);
    }

    public function badgePdf(
        EmployeeProfile $employeeProfile,
        IssueEmployeeBadge $issueEmployeeBadge,
        RenderEmployeeBadge $renderEmployeeBadge,
    ): StreamedResponse {
        $this->authorize('employees.manage');

        $employee = $issueEmployeeBadge->execute($employeeProfile);
        $pdfBytes = $renderEmployeeBadge->renderPdf($employee);

        return response()->streamDownload(
            static function () use ($pdfBytes): void {
                echo $pdfBytes;
            },
            'mitarbeiter-badge.pdf',
            ['Content-Type' => 'application/pdf'],
        );
    }
}
