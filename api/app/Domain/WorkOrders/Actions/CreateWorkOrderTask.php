<?php

namespace App\Domain\WorkOrders\Actions;

use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderTask;

final class CreateWorkOrderTask
{
    /**
     * @param  array{
     *     title: string,
     *     work_order_item_id?: string|null,
     *     assigned_user_id?: string|null,
     *     due_at?: string|null,
     *     source?: string
     * }  $data
     */
    public function execute(WorkOrder $workOrder, array $data, ?User $actor = null): WorkOrderTask
    {
        return WorkOrderTask::query()->create([
            'work_order_id' => $workOrder->id,
            'work_order_item_id' => $data['work_order_item_id'] ?? null,
            'title' => $data['title'],
            'assigned_user_id' => $data['assigned_user_id'] ?? null,
            'due_at' => $data['due_at'] ?? null,
            'source' => $data['source'] ?? WorkOrderTask::SOURCE_MANUAL,
            'created_at' => now(),
        ]);
    }
}
