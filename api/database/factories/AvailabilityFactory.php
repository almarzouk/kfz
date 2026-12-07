<?php

namespace Database\Factories;

use App\Domain\People\States\AvailabilityKind;
use App\Models\Availability;
use App\Models\EmployeeProfile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Availability>
 */
class AvailabilityFactory extends Factory
{
    protected $model = Availability::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $starts = now()->addDays(3);

        return [
            'kind' => AvailabilityKind::Vacation->value,
            'starts_on' => $starts->toDateString(),
            'ends_on' => $starts->copy()->addDays(4)->toDateString(),
            'note' => 'Urlaub',
        ];
    }

    public function forEmployee(EmployeeProfile $employee): static
    {
        return $this->state(fn (): array => [
            'employee_id' => $employee->id,
            'company_id' => $employee->company_id,
        ]);
    }

    public function approved(): static
    {
        return $this->state(fn (): array => [
            'approved_by' => null,
        ]);
    }
}
