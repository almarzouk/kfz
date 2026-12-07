<?php

namespace App\Domain\WorkOrders\Actions;

use App\Models\User;
use App\Models\WorkOrderTask;

final class ToggleWorkOrderTaskDone
{
    public function execute(WorkOrderTask $task, ?User $actor = null, ?bool $done = null): WorkOrderTask
    {
        $shouldMarkDone = $done ?? ! $task->isDone();

        if ($shouldMarkDone) {
            $task->done_at = now();
            $task->done_by = $actor?->id;
        } else {
            $task->done_at = null;
            $task->done_by = null;
        }

        $task->save();

        return $task;
    }
}
