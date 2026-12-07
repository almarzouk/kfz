<?php

namespace App\Domain\WorkOrders\Actions;

use App\Models\WorkOrderTask;
use Illuminate\Support\Carbon;

final class UpdateWorkOrderTask
{
    /**
     * @param  array{
     *     title?: string,
     *     assigned_user_id?: string|null,
     *     due_at?: string|null
     * }  $data
     */
    public function execute(WorkOrderTask $task, array $data): WorkOrderTask
    {
        if (array_key_exists('title', $data)) {
            $task->title = $data['title'];
        }

        if (array_key_exists('assigned_user_id', $data)) {
            $task->assigned_user_id = $data['assigned_user_id'];
        }

        if (array_key_exists('due_at', $data)) {
            $task->due_at = $data['due_at'] !== null ? Carbon::parse($data['due_at']) : null;
        }

        $task->save();

        return $task;
    }
}
