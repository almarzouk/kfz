<?php

namespace App\Http\Controllers;

use App\Domain\WorkOrders\Actions\CreateWorkOrder;
use App\Domain\WorkOrders\Actions\TransitionWorkOrderStatus;
use App\Domain\WorkOrders\Actions\UpdateWorkOrder;
use App\Domain\WorkOrders\States\WorkOrderStatus;
use App\Http\Resources\WorkOrders\WorkOrderListResource;
use App\Http\Resources\WorkOrders\WorkOrderResource;
use App\Models\Company;
use App\Models\Vehicle;
use App\Models\WorkOrder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class WorkOrderController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('work_orders.view');

        $validated = $request->validate([
            'status' => ['nullable', Rule::in(WorkOrderStatus::values())],
            'customer_id' => ['nullable', 'uuid'],
            'vehicle_id' => ['nullable', 'uuid'],
            'q' => ['nullable', 'string', 'max:120'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = WorkOrder::query()
            ->with(['customer', 'vehicle', 'items'])
            ->orderByDesc('updated_at');

        if (! empty($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        if (! empty($validated['customer_id'])) {
            $query->where('customer_id', $validated['customer_id']);
        }

        if (! empty($validated['vehicle_id'])) {
            $query->where('vehicle_id', $validated['vehicle_id']);
        }

        if (! empty($validated['q'])) {
            $needle = '%'.mb_strtolower($validated['q']).'%';
            $query->where(function ($builder) use ($needle): void {
                $builder
                    ->whereRaw('LOWER(number) LIKE ?', [$needle])
                    ->orWhereHas('vehicle', fn ($vehicleQuery) => $vehicleQuery->whereRaw('LOWER(plate) LIKE ?', [$needle]));
            });
        }

        return WorkOrderListResource::collection(
            $query->paginate($validated['per_page'] ?? 25)->withQueryString(),
        );
    }

    public function store(Request $request, CreateWorkOrder $createWorkOrder): JsonResponse
    {
        $this->authorize('work_orders.create');

        $validated = $request->validate([
            'customer_id' => ['required', 'uuid', 'exists:customers,id'],
            'vehicle_id' => ['required', 'uuid', 'exists:vehicles,id'],
            'priority' => ['nullable', 'in:normal,high,low'],
            'source' => ['nullable', 'in:manual,phone,portal,walk_in,automation'],
            'scheduled_at' => ['nullable', 'date'],
            'due_at' => ['nullable', 'date'],
            'customer_wishes' => ['nullable', 'string', 'max:2000'],
            'internal_notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $this->assertVehicleBelongsToCustomer($validated['vehicle_id'], $validated['customer_id']);

        $user = $request->user();
        abort_if($user === null, 401);

        $company = Company::query()->findOrFail($user->company_id);
        $workOrder = $createWorkOrder->execute($company, $validated, $user);

        return response()->json([
            'data' => new WorkOrderResource($workOrder->load(['customer', 'vehicle', 'statusEvents'])),
        ], 201);
    }

    public function show(Request $request, WorkOrder $workOrder): WorkOrderResource
    {
        $this->authorize('work_orders.view');

        $includes = collect(explode(',', (string) $request->query('include', '')))
            ->map(fn (string $value): string => trim($value))
            ->filter()
            ->all();

        $relations = [];

        if (in_array('customer', $includes, true)) {
            $relations[] = 'customer';
        }

        if (in_array('vehicle', $includes, true)) {
            $relations[] = 'vehicle';
        }

        if (in_array('status_events', $includes, true)) {
            $relations[] = 'statusEvents';
        }

        if (in_array('items', $includes, true)) {
            $relations[] = 'items';
        }

        if (in_array('tasks', $includes, true)) {
            $relations[] = 'tasks';
        }

        if (in_array('media', $includes, true)) {
            $relations[] = 'media';
        }

        if (in_array('comments', $includes, true)) {
            $relations[] = 'comments.author';
        }

        if ($relations !== []) {
            $workOrder->load($relations);
        }

        return new WorkOrderResource($workOrder);
    }

    public function update(Request $request, WorkOrder $workOrder, UpdateWorkOrder $updateWorkOrder): JsonResponse
    {
        $this->authorize('work_orders.create');

        $validated = $request->validate([
            'priority' => ['sometimes', 'in:normal,high,low'],
            'source' => ['sometimes', 'in:manual,phone,portal,walk_in,automation'],
            'scheduled_at' => ['sometimes', 'nullable', 'date'],
            'due_at' => ['sometimes', 'nullable', 'date'],
            'customer_wishes' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'internal_notes' => ['sometimes', 'nullable', 'string', 'max:5000'],
        ]);

        $workOrder = $updateWorkOrder->execute($workOrder, $validated);

        return response()->json([
            'data' => new WorkOrderResource($workOrder->load(['customer', 'vehicle'])),
        ]);
    }

    public function transitionStatus(
        Request $request,
        WorkOrder $workOrder,
        TransitionWorkOrderStatus $transitionStatus,
    ): JsonResponse {
        $this->authorize('work_orders.update_status');

        $validated = $request->validate([
            'status' => ['required', Rule::in(WorkOrderStatus::values())],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $to = WorkOrderStatus::from($validated['status']);
        $workOrder = $transitionStatus->execute($workOrder, $to, $request->user(), $validated['note'] ?? null);

        return response()->json([
            'data' => new WorkOrderResource($workOrder->load(['customer', 'vehicle', 'statusEvents'])),
        ]);
    }

    private function assertVehicleBelongsToCustomer(string $vehicleId, string $customerId): void
    {
        $vehicle = Vehicle::query()->find($vehicleId);

        if ($vehicle === null || $vehicle->customer_id !== $customerId) {
            throw ValidationException::withMessages([
                'vehicle_id' => ['Das Fahrzeug gehört nicht zum ausgewählten Kunden.'],
            ]);
        }
    }
}
