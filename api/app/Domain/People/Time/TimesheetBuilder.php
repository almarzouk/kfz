<?php

namespace App\Domain\People\Time;

use App\Models\EmployeeProfile;
use App\Models\TimeEntry;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

final class TimesheetBuilder
{
    /**
     * @return array{
     *   employee_id: string,
     *   month: string,
     *   target_minutes: int,
     *   totals: array<string, int>,
     *   warnings: list<array{date: string, code: string, message: string}>,
     *   entries: list<TimeEntry>
     * }
     */
    public function build(EmployeeProfile $employee, string $month): array
    {
        $start = Carbon::parse($month.'-01')->startOfMonth();
        $end = $start->copy()->endOfMonth();

        /** @var Collection<int, TimeEntry> $entries */
        $entries = TimeEntry::query()
            ->with(['workOrder', 'adjustedFrom', 'adjustedByUser'])
            ->where('employee_id', $employee->id)
            ->where('started_at', '>=', $start)
            ->where('started_at', '<=', $end)
            ->orderBy('started_at')
            ->get();

        $totals = [
            'attendance' => 0,
            'break' => 0,
            'work' => 0,
            'all' => 0,
        ];

        foreach ($entries as $entry) {
            $minutes = (int) round($entry->durationSeconds() / 60);
            $totals[$entry->kind->value] += $minutes;
            $totals['all'] += $minutes;
        }

        $weeklyHours = (float) ($employee->weekly_hours ?? 40);
        $targetMinutes = (int) round($weeklyHours * 60 * ($start->daysInMonth / 7));

        return [
            'employee_id' => $employee->id,
            'month' => $start->format('Y-m'),
            'target_minutes' => $targetMinutes,
            'totals' => $totals,
            'warnings' => TimesheetAnomalyDetector::forEntries($entries),
            'entries' => $entries->all(),
        ];
    }
}
