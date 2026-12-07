<?php

namespace App\Domain\People\Time;

use App\Domain\People\States\TimeEntryKind;
use App\Models\TimeEntry;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

final class TimesheetAnomalyDetector
{
    private const SIX_HOURS_SECONDS = 6 * 3600;

    private const REQUIRED_BREAK_SECONDS = 30 * 60;

    /**
     * @param  Collection<int, TimeEntry>|list<TimeEntry>  $entries
     * @return list<array{date: string, code: string, message: string}>
     */
    public static function forEntries(Collection|array $entries): array
    {
        $collection = $entries instanceof Collection ? $entries : collect($entries);
        $warnings = [];

        $byDate = $collection->groupBy(
            static fn (TimeEntry $entry): string => $entry->started_at->toDateString(),
        );

        foreach ($byDate as $date => $dayEntries) {
            $attendanceSeconds = $dayEntries
                ->filter(static fn (TimeEntry $entry): bool => $entry->kind === TimeEntryKind::Attendance)
                ->sum(static fn (TimeEntry $entry): int => $entry->durationSeconds());

            $workSeconds = $dayEntries
                ->filter(static fn (TimeEntry $entry): bool => $entry->kind === TimeEntryKind::Work)
                ->sum(static fn (TimeEntry $entry): int => $entry->durationSeconds());

            $breakSeconds = $dayEntries
                ->filter(static fn (TimeEntry $entry): bool => $entry->kind === TimeEntryKind::Break)
                ->sum(static fn (TimeEntry $entry): int => $entry->durationSeconds());

            $workedSeconds = $attendanceSeconds > 0
                ? max(0, $attendanceSeconds - $breakSeconds)
                : $workSeconds;

            if ($workedSeconds > self::SIX_HOURS_SECONDS && $breakSeconds < self::REQUIRED_BREAK_SECONDS) {
                $warnings[] = [
                    'date' => (string) $date,
                    'code' => 'missing_break',
                    'message' => 'Mehr als 6 Stunden ohne 30 Minuten Pause.',
                ];
            }

            $endedAt = $dayEntries
                ->map(static fn (TimeEntry $entry): ?Carbon => $entry->ended_at ?? $entry->started_at)
                ->max();

            if ($endedAt !== null && $workedSeconds > 10 * 3600) {
                $warnings[] = [
                    'date' => (string) $date,
                    'code' => 'daily_limit_exceeded',
                    'message' => 'Arbeitszeit über 10 Stunden.',
                ];
            }
        }

        return $warnings;
    }
}
