<?php

namespace App\Http\Controllers;

use App\Domain\WorkOrders\Actions\CreateWorkOrderTask;
use App\Domain\WorkOrders\Actions\DeleteWorkOrderTask;
use App\Domain\WorkOrders\Actions\ToggleWorkOrderTaskDone;
use App\Domain\WorkOrders\Actions\UpdateWorkOrderTask;
use App\Http\Resources\WorkOrders\WorkOrderTaskResource;
use App\Models\WorkOrder;
use App\Models\WorkOrderTask;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class WorkOrderTaskController extends Controller
{
    public function index(WorkOrder $workOrder): AnonymousResourceCollection
    {
        $this->authorize('work_orders.view');

        return WorkOrderTaskResource::collection(
            $workOrder->tasks()->orderBy('created_at')->get(),
        );
    }

    public function store(
        Request $request,
        WorkOrder $workOrder,
        CreateWorkOrderTask $createTask,
    ): JsonResponse {
        $this->authorize('work_orders.update_status');

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'work_order_item_id' => ['nullable', 'uuid'],
            'assigned_user_id' => ['nullable', 'uuid'],
            'due_at' => ['nullable', 'date'],
        ]);

        $task = $createTask->execute($workOrder, $validated, $this->staffUser($request));

        return response()->json([
            'data' => new WorkOrderTaskResource($task),
        ], 201);
    }

    public function update(
        Request $request,
        WorkOrder $workOrder,
        WorkOrderTask $workOrderTask,
        UpdateWorkOrderTask $updateTask,
    ): JsonResponse {
        $this->authorize('work_orders.update_status');

        abort_if($workOrderTask->work_order_id !== $workOrder->id, 404);

        $validated = $request->validate([
            'title' => ['sometimes', 'string', 'max:200'],
            'assigned_user_id' => ['sometimes', 'nullable', 'uuid'],
            'due_at' => ['sometimes', 'nullable', 'date'],
        ]);

        $task = $updateTask->execute($workOrderTask, $validated);

        return response()->json([
            'data' => new WorkOrderTaskResource($task),
        ]);
    }

    public function toggleDone(
        Request $request,
        WorkOrder $workOrder,
        WorkOrderTask $workOrderTask,
        ToggleWorkOrderTaskDone $toggleDone,
    ): JsonResponse {
        $this->authorize('work_orders.update_status');

        abort_if($workOrderTask->work_order_id !== $workOrder->id, 404);

        $validated = $request->validate([
            'done' => ['nullable', 'boolean'],
        ]);

        $task = $toggleDone->execute(
            $workOrderTask,
            $this->staffUser($request),
            $validated['done'] ?? null,
        );

        return response()->json([
            'data' => new WorkOrderTaskResource($task),
        ]);
    }

    public function destroy(
        WorkOrder $workOrder,
        WorkOrderTask $workOrderTask,
        DeleteWorkOrderTask $deleteTask,
    ): JsonResponse {
        $this->authorize('work_orders.update_status');

        abort_if($workOrderTask->work_order_id !== $workOrder->id, 404);

        $deleteTask->execute($workOrderTask);

        return response()->json(null, 204);
    }
}
