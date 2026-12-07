<?php

namespace App\Domain\Kiosk;

use App\Domain\People\States\TimeEntryKind;
use App\Domain\People\States\TimeEntrySource;
use App\Domain\People\Time\ClockIn;
use App\Domain\People\Time\ClockOut;
use App\Domain\People\Time\StartBreak;
use App\Domain\People\Time\StartWorkTimer;
use App\Domain\People\Time\StopWorkTimer;
use App\Models\EmployeeProfile;
use App\Models\TimeEntry;
use App\Models\WorkOrder;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

final class ProcessKioskAction
{
    public function __construct(
        private readonly ClockIn $clockIn,
        private readonly ClockOut $clockOut,
        private readonly StartBreak $startBreak,
        private readonly StartWorkTimer $startWorkTimer,
        private readonly StopWorkTimer $stopWorkTimer,
    ) {}

    /** @return array{action: string, entry: TimeEntry|null} */
    public function execute(
        EmployeeProfile $employee,
        string $action,
        ?Carbon $at = null,
        ?WorkOrder $workOrder = null,
    ): array {
        $source = TimeEntrySource::Kiosk;
        $moment = $at ?? Carbon::now();

        return match ($action) {
            'kommen' => $this->kommen($employee, $source, $moment),
            'pause' => [
                'action' => 'pause',
                'entry' => $this->startBreak->execute($employee, $source, $moment),
            ],
            'gehen' => $this->gehen($employee, $source, $moment),
            'work_start' => [
                'action' => 'work_start',
                'entry' => $this->startWorkTimer->execute(
                    $employee,
                    $workOrder ?? throw ValidationException::withMessages([
                        'work_order' => 'Auftrag erforderlich.',
                    ]),
                    null,
                    $source,
                    $moment,
                ),
            ],
            default => throw ValidationException::withMessages([
                'action' => 'Unbekannte Aktion.',
            ]),
        };
    }

    /** @return array{action: string, entry: TimeEntry} */
    private function kommen(EmployeeProfile $employee, TimeEntrySource $source, Carbon $moment): array
    {
        $openBreak = TimeEntry::query()
            ->where('employee_id', $employee->id)
            ->where('kind', TimeEntryKind::Break)
            ->whereNull('ended_at')
            ->first();

        if ($openBreak !== null) {
            $openBreak->ended_at = $moment;
            $openBreak->save();
        }

        $openAttendance = TimeEntry::query()
            ->where('employee_id', $employee->id)
            ->where('kind', TimeEntryKind::Attendance)
            ->whereNull('ended_at')
            ->first();

        if ($openAttendance !== null) {
            return ['action' => 'kommen', 'entry' => $openAttendance];
        }

        return [
            'action' => 'kommen',
            'entry' => $this->clockIn->execute($employee, $source, $moment),
        ];
    }

    /** @return array{action: string, entry: TimeEntry|null} */
    private function gehen(EmployeeProfile $employee, TimeEntrySource $source, Carbon $moment): array
    {
        $this->stopWorkTimer->execute($employee, $moment);

        $open = TimeEntry::query()
            ->where('employee_id', $employee->id)
            ->whereIn('kind', [TimeEntryKind::Attendance, TimeEntryKind::Break])
            ->whereNull('ended_at')
            ->orderByDesc('started_at')
            ->first();

        if ($open === null) {
            return ['action' => 'gehen', 'entry' => null];
        }

        $open->ended_at = $moment;
        $open->save();

        return ['action' => 'gehen', 'entry' => $open];
    }
}
