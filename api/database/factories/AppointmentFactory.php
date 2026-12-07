<?php

namespace Database\Factories;

use App\Models\Appointment;
use App\Models\Customer;
use App\Models\Vehicle;
use App\Models\WorkshopResource;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Appointment>
 */
class AppointmentFactory extends Factory
{
    protected $model = Appointment::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $startsAt = now()->addDays($this->faker->numberBetween(1, 14))->setTime(9, 0);

        return [
            'title' => $this->faker->randomElement(['Inspektion', 'HU/AU', 'Ölwechsel', 'Diagnose']),
            'service_type' => 'service',
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addHour(),
            'status' => 'geplant',
            'source' => 'manual',
        ];
    }

    public function forCustomer(Customer $customer): static
    {
        return $this->state(fn (): array => [
            'customer_id' => $customer->id,
            'vehicle_id' => Vehicle::factory()->create([
                'company_id' => $customer->company_id,
                'customer_id' => $customer->id,
            ])->id,
        ]);
    }

    public function onResource(WorkshopResource $resource): static
    {
        return $this->state(fn (): array => [
            'resource_id' => $resource->id,
            'company_id' => $resource->company_id,
        ]);
    }
}
