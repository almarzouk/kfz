<?php

namespace App\Domain\People\Actions;

use App\Models\EmployeeProfile;

final class UpdateEmployeeProfile
{
    /** @param array<string, mixed> $input */
    public function execute(EmployeeProfile $employee, array $input): EmployeeProfile
    {
        $employee->fill([
            'user_id' => $input['user_id'] ?? $employee->user_id,
            'first_name' => $input['first_name'] ?? $employee->first_name,
            'last_name' => $input['last_name'] ?? $employee->last_name,
            'phone' => $input['phone'] ?? $employee->phone,
            'address' => $input['address'] ?? $employee->address,
            'employment_start' => $input['employment_start'] ?? $employee->employment_start,
            'weekly_hours' => $input['weekly_hours'] ?? $employee->weekly_hours,
            'hourly_cost_cents' => $input['hourly_cost_cents'] ?? $employee->hourly_cost_cents,
            'hourly_bill_cents' => $input['hourly_bill_cents'] ?? $employee->hourly_bill_cents,
            'color' => $input['color'] ?? $employee->color,
            'active' => $input['active'] ?? $employee->active,
        ]);
        $employee->save();

        return $employee->fresh(['user', 'qualifications']) ?? $employee;
    }
}
