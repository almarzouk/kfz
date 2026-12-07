<?php

namespace App\Domain\People\Time;

use App\Domain\People\Events\BreakStarted;
use App\Domain\People\States\TimeEntryKind;
use App\Domain\People\States\TimeEntrySource;
use App\Models\EmployeeProfile;
use App\Models\TimeEntry;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

final class StartBreak
{
    public function execute(
        EmployeeProfile $employee,
        TimeEntrySource $source = TimeEntrySource::Mobile,
        ?Carbon $at = null,
    ): TimeEntry {
        $moment = $at ?? Carbon::now();

        $openBreak = TimeEntry::query()
            ->where('employee_id', $employee->id)
            ->where('kind', TimeEntryKind::Break)
            ->whereNull('ended_at')
            ->exists();

        if ($openBreak) {
            throw ValidationException::withMessages([
                'break' => 'Pause läuft bereits.',
            ]);
        }

        $openAttendance = TimeEntry::query()
            ->where('employee_id', $employee->id)
            ->where('kind', TimeEntryKind::Attendance)
            ->whereNull('ended_at')
            ->first();

        if ($openAttendance !== null) {
            $openAttendance->ended_at = $moment;
            $openAttendance->save();
        }

        $entry = TimeEntry::query()->create([
            'employee_id' => $employee->id,
            'kind' => TimeEntryKind::Break,
            'started_at' => $moment,
            'source' => $source,
        ]);

        BreakStarted::dispatch($entry);

        return $entry;
    }
}
