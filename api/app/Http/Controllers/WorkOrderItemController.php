<?php

namespace App\Http\Controllers;

use App\Domain\WorkOrders\Actions\CreateWorkOrderItem;
use App\Domain\WorkOrders\Actions\DeleteWorkOrderItem;
use App\Domain\WorkOrders\Actions\ReorderWorkOrderItems;
use App\Domain\WorkOrders\Actions\UpdateWorkOrderItem;
use App\Domain\WorkOrders\States\WorkOrderStatus;
use App\Http\Resources\WorkOrders\WorkOrderItemResource;
use App\Models\WorkOrder;
use App\Models\WorkOrderItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class WorkOrderItemController extends Controller
{
    public function index(WorkOrder $workOrder): AnonymousResourceCollection
    {
        $this->authorize('work_orders.view');

        return WorkOrderItemResource::collection(
            $workOrder->items()->orderBy('position')->get(),
        );
    }

    public function store(Request $request, WorkOrder $workOrder, CreateWorkOrderItem $createItem): JsonResponse
    {
        $this->authorize('work_orders.pricing');

        $validated = $request->validate($this->itemRules());

        $item = $createItem->execute($workOrder, $validated);

        return response()->json([
            'data' => new WorkOrderItemResource($item),
        ], 201);
    }

    public function update(
        Request $request,
        WorkOrder $workOrder,
        WorkOrderItem $workOrderItem,
        UpdateWorkOrderItem $updateItem,
    ): JsonResponse {
        $this->authorize('work_orders.pricing');

        abort_if($workOrderItem->work_order_id !== $workOrder->id, 404);

        $validated = $request->validate($this->itemRules(partial: true));

        $item = $updateItem->execute($workOrderItem, $validated);

        return response()->json([
            'data' => new WorkOrderItemResource($item),
        ]);
    }

    public function destroy(
        WorkOrder $workOrder,
        WorkOrderItem $workOrderItem,
        DeleteWorkOrderItem $deleteItem,
    ): JsonResponse {
        $this->authorize('work_orders.pricing');

        abort_if($workOrderItem->work_order_id !== $workOrder->id, 404);

        $deleteItem->execute($workOrderItem);

        return response()->json(null, 204);
    }

    public function reorder(
        Request $request,
        WorkOrder $workOrder,
        ReorderWorkOrderItems $reorderItems,
    ): JsonResponse {
        $this->authorize('work_orders.pricing');

        $validated = $request->validate([
            'ordered_ids' => ['required', 'array', 'min:1'],
            'ordered_ids.*' => ['uuid'],
        ]);

        $reorderItems->execute($workOrder, $validated['ordered_ids']);

        return response()->json([
            'data' => WorkOrderItemResource::collection(
                $workOrder->items()->orderBy('position')->get(),
            ),
        ]);
    }

    public function statusTransitions(): JsonResponse
    {
        $this->authorize('work_orders.view');

        $boardStatuses = [
            WorkOrderStatus::Anfrage,
            WorkOrderStatus::TerminGeplant,
            WorkOrderStatus::FahrzeugAngenommen,
            WorkOrderStatus::Diagnose,
            WorkOrderStatus::KvaVersendet,
            WorkOrderStatus::FreigabeErhalten,
            WorkOrderStatus::InArbeit,
            WorkOrderStatus::Qualitaetskontrolle,
            WorkOrderStatus::FertigZurAbholung,
            WorkOrderStatus::Abgeschlossen,
        ];

        $transitions = [];

        foreach (WorkOrderStatus::cases() as $from) {
            $transitions[$from->value] = array_values(array_map(
                static fn (WorkOrderStatus $to): string => $to->value,
                array_filter(
                    WorkOrderStatus::cases(),
                    static fn (WorkOrderStatus $to): bool => $from->canTransitionTo($to),
                ),
            ));
        }

        return response()->json([
            'data' => [
                'board_statuses' => array_map(
                    static fn (WorkOrderStatus $status): array => [
                        'value' => $status->value,
                        'label' => $status->label(),
                    ],
                    $boardStatuses,
                ),
                'transitions' => $transitions,
            ],
        ]);
    }

    /** @return array<string, mixed> */
    private function itemRules(bool $partial = false): array
    {
        $required = $partial ? 'sometimes' : 'required';

        return [
            'type' => [$required, Rule::in([
                WorkOrderItem::TYPE_LABOR,
                WorkOrderItem::TYPE_PART,
                WorkOrderItem::TYPE_FEE,
                WorkOrderItem::TYPE_TEXT,
            ])],
            'title' => [$required, 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:2000'],
            'position' => ['nullable', 'integer', 'min:1'],
            'qty' => ['nullable', 'numeric', 'min:0'],
            'unit' => ['nullable', 'string', 'max:20'],
            'unit_price_cents' => ['nullable', 'integer', 'min:0'],
            'vat_rate' => ['nullable', 'numeric', 'in:19,7,0'],
            'discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'labor_minutes_est' => ['nullable', 'integer', 'min:0'],
            'labor_minutes_actual' => ['nullable', 'integer', 'min:0'],
            'approval_status' => ['nullable', Rule::in([
                WorkOrderItem::APPROVAL_NOT_REQUIRED,
                WorkOrderItem::APPROVAL_PENDING,
                WorkOrderItem::APPROVAL_APPROVED,
                WorkOrderItem::APPROVAL_DECLINED,
            ])],
        ];
    }
}
