<?php

namespace App\Domain\People\Time;

use App\Domain\People\Events\WorkTimerStarted;
use App\Domain\People\Events\WorkTimerStopped;
use App\Domain\People\States\TimeEntryKind;
use App\Domain\People\States\TimeEntrySource;
use App\Models\EmployeeProfile;
use App\Models\TimeEntry;
use App\Models\WorkOrder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

final class StartWorkTimer
{
    public function execute(
        EmployeeProfile $employee,
        WorkOrder $workOrder,
        ?string $workOrderItemId = null,
        TimeEntrySource $source = TimeEntrySource::Mobile,
        ?Carbon $at = null,
    ): TimeEntry {
        return DB::transaction(function () use ($employee, $workOrder, $workOrderItemId, $source, $at): TimeEntry {
            $now = $at ?? Carbon::now();

            $running = TimeEntry::query()
                ->where('employee_id', $employee->id)
                ->where('kind', TimeEntryKind::Work)
                ->whereNull('ended_at')
                ->lockForUpdate()
                ->first();

            if ($running !== null) {
                $running->ended_at = $now;
                $running->save();
                WorkTimerStopped::dispatch($running);
            }

            $entry = TimeEntry::query()->create([
                'employee_id' => $employee->id,
                'kind' => TimeEntryKind::Work,
                'work_order_id' => $workOrder->id,
                'work_order_item_id' => $workOrderItemId,
                'started_at' => $now,
                'source' => $source,
            ]);

            WorkTimerStarted::dispatch($entry);

            return $entry->fresh(['workOrder', 'employee']) ?? $entry;
        });
    }
}
