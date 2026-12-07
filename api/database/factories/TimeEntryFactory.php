<?php

namespace Database\Factories;

use App\Domain\People\States\TimeEntryKind;
use App\Domain\People\States\TimeEntrySource;
use App\Models\EmployeeProfile;
use App\Models\TimeEntry;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * @extends Factory<TimeEntry>
 */
class TimeEntryFactory extends Factory
{
    protected $model = TimeEntry::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $started = Carbon::now()->subHours(2);

        return [
            'employee_id' => EmployeeProfile::factory(),
            'kind' => TimeEntryKind::Work,
            'started_at' => $started,
            'ended_at' => $started->copy()->addHour(),
            'source' => TimeEntrySource::Mobile,
        ];
    }

    public function running(): static
    {
        return $this->state(fn (): array => [
            'ended_at' => null,
            'started_at' => Carbon::now()->subMinutes(15),
        ]);
    }

    public function attendance(): static
    {
        return $this->state(fn (): array => [
            'kind' => TimeEntryKind::Attendance,
            'work_order_id' => null,
            'work_order_item_id' => null,
        ]);
    }

    public function work(): static
    {
        return $this->state(fn (): array => [
            'kind' => TimeEntryKind::Work,
        ]);
    }
}
