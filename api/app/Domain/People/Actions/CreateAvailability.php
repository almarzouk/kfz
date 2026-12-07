<?php

namespace App\Domain\People\Actions;

use App\Domain\People\States\AvailabilityKind;
use App\Models\Availability;
use App\Models\EmployeeProfile;
use Illuminate\Support\Carbon;

final class CreateAvailability
{
    /** @param array<string, mixed> $input */
    public function execute(EmployeeProfile $employee, array $input): Availability
    {
        $kind = AvailabilityKind::from($input['kind']);
        $startsOn = Carbon::parse($input['starts_on'])->startOfDay();
        $endsOn = Carbon::parse($input['ends_on'])->startOfDay();

        if ($endsOn->lt($startsOn)) {
            throw new \InvalidArgumentException('ends_on must be on or after starts_on.');
        }

        return Availability::query()->create([
            'employee_id' => $employee->id,
            'kind' => $kind->value,
            'pattern' => $input['pattern'] ?? null,
            'starts_on' => $startsOn->toDateString(),
            'ends_on' => $endsOn->toDateString(),
            'note' => $input['note'] ?? null,
            'approved_by' => $kind === AvailabilityKind::WeeklyPattern ? ($input['approved_by'] ?? null) : null,
        ]);
    }
}
