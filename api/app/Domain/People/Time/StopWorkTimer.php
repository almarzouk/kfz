<?php

namespace App\Domain\People\Time;

use App\Domain\People\Events\WorkTimerStopped;
use App\Domain\People\States\TimeEntryKind;
use App\Models\EmployeeProfile;
use App\Models\TimeEntry;
use Illuminate\Support\Carbon;

final class StopWorkTimer
{
    public function execute(EmployeeProfile $employee, ?Carbon $at = null): ?TimeEntry
    {
        $moment = $at ?? Carbon::now();

        $running = TimeEntry::query()
            ->where('employee_id', $employee->id)
            ->where('kind', TimeEntryKind::Work)
            ->whereNull('ended_at')
            ->first();

        if ($running === null) {
            return null;
        }

        $running->ended_at = $moment;
        $running->save();

        WorkTimerStopped::dispatch($running);

        return $running->fresh(['workOrder', 'employee']);
    }
}
