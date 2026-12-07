<?php

namespace App\Domain\People\Time;

use App\Domain\People\Events\ClockedIn;
use App\Domain\People\States\TimeEntryKind;
use App\Domain\People\States\TimeEntrySource;
use App\Models\EmployeeProfile;
use App\Models\TimeEntry;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

final class ClockIn
{
    public function execute(
        EmployeeProfile $employee,
        TimeEntrySource $source = TimeEntrySource::Mobile,
        ?Carbon $at = null,
    ): TimeEntry {
        $moment = $at ?? Carbon::now();

        $open = TimeEntry::query()
            ->where('employee_id', $employee->id)
            ->whereIn('kind', [TimeEntryKind::Attendance, TimeEntryKind::Break])
            ->whereNull('ended_at')
            ->exists();

        if ($open) {
            throw ValidationException::withMessages([
                'clock' => 'Bereits eingestempelt.',
            ]);
        }

        $entry = TimeEntry::query()->create([
            'employee_id' => $employee->id,
            'kind' => TimeEntryKind::Attendance,
            'started_at' => $moment,
            'source' => $source,
        ]);

        ClockedIn::dispatch($entry);

        return $entry;
    }
}
