<?php

namespace Database\Factories;

use App\Models\EmployeeProfile;
use App\Models\EmployeeQualification;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EmployeeQualification>
 */
class EmployeeQualificationFactory extends Factory
{
    protected $model = EmployeeQualification::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'type' => 'au_berechtigung',
            'label' => 'AU-Berechtigung',
            'issued_at' => now()->subYear()->toDateString(),
            'expires_at' => now()->addYear()->toDateString(),
        ];
    }

    public function forEmployee(EmployeeProfile $employee): static
    {
        return $this->state(fn (): array => [
            'employee_id' => $employee->id,
            'company_id' => $employee->company_id,
        ]);
    }

    public function expiringInDays(int $days): static
    {
        return $this->state(fn (): array => [
            'expires_at' => now()->addDays($days)->toDateString(),
        ]);
    }
}
