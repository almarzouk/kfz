<?php

namespace App\Domain\WorkOrders\Actions;

use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderComment;

final class CreateWorkOrderComment
{
    public function execute(WorkOrder $workOrder, string $body, ?User $author = null): WorkOrderComment
    {
        return WorkOrderComment::query()->create([
            'work_order_id' => $workOrder->id,
            'body' => $body,
            'author_id' => $author?->id,
            'created_at' => now(),
        ]);
    }
}
