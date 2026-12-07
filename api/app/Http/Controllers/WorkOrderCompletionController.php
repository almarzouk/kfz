<?php

namespace App\Http\Controllers;

use App\Domain\Automation\Schedules\CompleteWorkOrder;
use App\Domain\Automation\Schedules\ServiceType;
use App\Domain\WorkOrders\Exceptions\WorkOrderTransitionException;
use App\Http\Resources\WorkOrders\WorkOrderResource;
use App\Models\WorkOrder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class WorkOrderCompletionController extends Controller
{
    public function preview(WorkOrder $workOrder, CompleteWorkOrder $completeWorkOrder): JsonResponse
    {
        $this->authorize('work_orders.update_status');

        return response()->json([
            'data' => $completeWorkOrder->preview($workOrder),
        ]);
    }

    public function complete(Request $request, WorkOrder $workOrder, CompleteWorkOrder $completeWorkOrder): JsonResponse
    {
        $this->authorize('work_orders.update_status');

        $validated = $request->validate([
            'service_types' => ['present', 'array'],
            'service_types.*' => ['string', Rule::in(ServiceType::values())],
            'performed_at' => ['nullable', 'date'],
            'mileage_km' => ['nullable', 'integer', 'min:0'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $result = $completeWorkOrder->execute(
                $workOrder,
                $validated['service_types'],
                $request->user(),
                isset($validated['performed_at']) ? Carbon::parse($validated['performed_at']) : null,
                $validated['mileage_km'] ?? null,
                $validated['note'] ?? null,
            );
        } catch (WorkOrderTransitionException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], 409);
        }

        return response()->json([
            'data' => [
                'work_order' => new WorkOrderResource($result['work_order']),
                'service_records' => collect($result['service_records'])->map(fn ($record) => [
                    'id' => $record->id,
                    'service_type' => $record->service_type,
                    'performed_at' => $record->performed_at->toDateString(),
                    'mileage_km' => $record->mileage_km,
                ]),
            ],
        ]);
    }
}
