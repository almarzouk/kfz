<?php

namespace App\Domain\People\Time;

use App\Domain\People\Events\ClockedOut;
use App\Domain\People\States\TimeEntryKind;
use App\Models\EmployeeProfile;
use App\Models\TimeEntry;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

final class ClockOut
{
    public function execute(EmployeeProfile $employee, ?Carbon $at = null): TimeEntry
    {
        $moment = $at ?? Carbon::now();

        $open = TimeEntry::query()
            ->where('employee_id', $employee->id)
            ->whereIn('kind', [TimeEntryKind::Attendance, TimeEntryKind::Break])
            ->whereNull('ended_at')
            ->orderByDesc('started_at')
            ->first();

        if ($open === null) {
            throw ValidationException::withMessages([
                'clock' => 'Nicht eingestempelt.',
            ]);
        }

        $open->ended_at = $moment;
        $open->save();

        ClockedOut::dispatch($open);

        return $open;
    }
}
