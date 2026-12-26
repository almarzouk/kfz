<?php

namespace App\Domain\Platform\Demo;

use App\Domain\People\States\TimeEntryKind;
use App\Domain\People\States\TimeEntrySource;
use App\Models\EmployeeProfile;
use App\Models\TimeEntry;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Random\Randomizer;

/**
 * Clocked hours of the demo team: attendance and breaks for everybody, time on
 * orders for the people on the lifts. Must run inside the demo company's tenant context.
 */
final class DemoTimeClock
{
    /**
     * @param  list<Carbon>  $days  midnight of the working days that lie behind, local time
     */
    public function seed(Randomizer $random, array $days, ?User $mechanic): void
    {
        if ($days === []) {
            return;
        }

        $orders = WorkOrder::query()
            ->where('created_at', '>=', min($days)->copy()->subDays(14)->utc())
            ->orderBy('created_at')
            ->orderBy('id')
            ->get(['id', 'created_at', 'completed_at']);

        foreach (EmployeeProfile::query()->where('active', true)->orderBy('created_at')->orderBy('id')->get() as $i => $employee) {
            // The people without a login work on the lifts, like the mechanic with one.
            $onLift = $employee->user_id === null || $employee->user_id === $mechanic?->id;
            $partTime = (float) $employee->weekly_hours < 35;

            foreach ($days as $n => $day) {
                // A day off now and then.
                if ($random->getInt(1, 22) === 1) {
                    continue;
                }

                $start = $day->copy()->setTime(7, 15 + $random->getInt(0, 20));
                $end = $partTime ? $day->copy()->setTime(13, 15 + $random->getInt(0, 30)) : $day->copy()->setTime(16, $random->getInt(0, 35));
                // One long day without a proper break, so that the working time check has something to say.
                $short = $onLift && $n === 6 && $i % 3 === 0;
                $noon = $day->copy()->setTime(12, $random->getInt(0, 10));
                $back = $noon->copy()->addMinutes($short ? 15 : $random->getInt(31, 45));

                $this->clock($employee, TimeEntryKind::Attendance, $start, $end);

                if (! $partTime) {
                    $this->clock($employee, TimeEntryKind::Break, $noon, $back);
                }

                if ($onLift) {
                    $this->ordersOfTheDay($random, $employee, $orders, $day, [[$start, $noon], [$back, $end]]);
                }
            }
        }
    }

    /**
     * @param  Collection<int, WorkOrder>  $orders
     * @param  list<array{0: Carbon, 1: Carbon}>  $shifts
     */
    private function ordersOfTheDay(Randomizer $random, EmployeeProfile $employee, Collection $orders, Carbon $day, array $shifts): void
    {
        $open = $orders->filter(
            fn (WorkOrder $order): bool => $order->created_at < $day->copy()->addDay()
                && ($order->completed_at === null || $order->completed_at >= $day),
        )->values();

        if ($open->isEmpty()) {
            return;
        }

        foreach ($shifts as [$from, $until]) {
            $cursor = $from->copy()->addMinutes($random->getInt(3, 9));

            while ($cursor->copy()->addMinutes(40)->lessThan($until)) {
                $ends = $cursor->copy()->addMinutes($random->getInt(40, 130));
                $ends = $ends->greaterThan($until) ? $until->copy()->subMinutes(3) : $ends;
                $this->clock($employee, TimeEntryKind::Work, $cursor, $ends, $open[$random->getInt(0, $open->count() - 1)]);
                $cursor = $ends->copy()->addMinutes($random->getInt(4, 14));
            }
        }
    }

    private function clock(EmployeeProfile $employee, TimeEntryKind $kind, Carbon $from, Carbon $until, ?WorkOrder $order = null): void
    {
        TimeEntry::query()->create([
            'employee_id' => $employee->id,
            'kind' => $kind,
            'work_order_id' => $order?->id,
            'started_at' => $from->copy()->utc(),
            'ended_at' => $until->copy()->utc(),
            'source' => TimeEntrySource::Kiosk,
        ]);
    }
}
