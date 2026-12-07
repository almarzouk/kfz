<?php

namespace App\Domain\WorkOrders\Actions;

use App\Models\WorkOrderTask;

final class DeleteWorkOrderTask
{
    public function execute(WorkOrderTask $task): void
    {
        $task->delete();
    }
}
