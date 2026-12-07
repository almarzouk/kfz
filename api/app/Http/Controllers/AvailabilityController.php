<?php

namespace App\Http\Controllers;

use App\Domain\People\Actions\ApproveAvailability;
use App\Domain\People\Actions\CreateAvailability;
use App\Domain\People\States\AvailabilityKind;
use App\Http\Resources\People\AvailabilityResource;
use App\Models\Availability;
use App\Models\EmployeeProfile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

final class AvailabilityController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('employees.view');

        $validated = $request->validate([
            'from' => ['required', 'date'],
            'to' => ['required', 'date', 'after_or_equal:from'],
            'employee_id' => ['sometimes', 'uuid', 'exists:employee_profiles,id'],
            'kind' => ['sometimes', Rule::in(AvailabilityKind::values())],
            'absences_only' => ['sometimes', 'boolean'],
        ]);

        $query = Availability::query()
            ->with('employee')
            ->where('starts_on', '<=', Carbon::parse($validated['to'])->toDateString())
            ->where('ends_on', '>=', Carbon::parse($validated['from'])->toDateString())
            ->orderBy('starts_on');

        if (isset($validated['employee_id'])) {
            $query->where('employee_id', $validated['employee_id']);
        }

        if (isset($validated['kind'])) {
            $query->where('kind', $validated['kind']);
        }

        if (filter_var($validated['absences_only'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            $query->whereIn('kind', [
                AvailabilityKind::Vacation->value,
                AvailabilityKind::Sick->value,
                AvailabilityKind::OtherAbsence->value,
            ]);
        }

        return AvailabilityResource::collection($query->get());
    }

    public function store(Request $request, CreateAvailability $createAvailability): JsonResponse
    {
        $this->authorize('employees.manage');

        $validated = $request->validate([
            'employee_id' => ['required', 'uuid', 'exists:employee_profiles,id'],
            'kind' => ['required', Rule::in(AvailabilityKind::values())],
            'pattern' => ['nullable', 'array'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        /** @var EmployeeProfile $employee */
        $employee = EmployeeProfile::query()->findOrFail($validated['employee_id']);
        $availability = $createAvailability->execute($employee, $validated);
        $availability->load('employee');

        return (new AvailabilityResource($availability))
            ->response()
            ->setStatusCode(201);
    }

    public function approve(
        Request $request,
        Availability $availability,
        ApproveAvailability $approveAvailability,
    ): AvailabilityResource {
        $this->authorize('employees.manage');

        $user = $request->user();
        abort_if($user === null, 401);

        $approved = $approveAvailability->execute($availability, $user);
        $approved->load('employee');

        return new AvailabilityResource($approved);
    }
}
