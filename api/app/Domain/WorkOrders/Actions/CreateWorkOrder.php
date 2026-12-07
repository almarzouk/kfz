<?php

namespace App\Domain\WorkOrders\Actions;

use App\Domain\WorkOrders\Events\WorkOrderCreated;
use App\Domain\WorkOrders\States\WorkOrderStatus;
use App\Models\Company;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderStatusEvent;
use App\Support\Sequences\WorkOrderNumberAllocator;
use Illuminate\Support\Facades\DB;

final class CreateWorkOrder
{
    public function __construct(private readonly WorkOrderNumberAllocator $numberAllocator) {}

    /**
     * @param array{
     *     customer_id: string,
     *     vehicle_id: string,
     *     priority?: string,
     *     source?: string,
     *     scheduled_at?: string|null,
     *     due_at?: string|null,
     *     customer_wishes?: string|null,
     *     internal_notes?: string|null
     * } $payload
     */
    public function execute(Company $company, array $payload, ?User $creator = null): WorkOrder
    {
        return DB::transaction(function () use ($company, $payload, $creator): WorkOrder {
            $number = $this->numberAllocator->next($company);

            $workOrder = WorkOrder::query()->create([
                'customer_id' => $payload['customer_id'],
                'vehicle_id' => $payload['vehicle_id'],
                'number' => $number,
                'status' => WorkOrderStatus::Anfrage->value,
                'priority' => $payload['priority'] ?? 'normal',
                'source' => $payload['source'] ?? 'manual',
                'scheduled_at' => $payload['scheduled_at'] ?? null,
                'due_at' => $payload['due_at'] ?? null,
                'customer_wishes' => $payload['customer_wishes'] ?? null,
                'internal_notes' => $payload['internal_notes'] ?? null,
                'created_by' => $creator?->id,
            ]);

            WorkOrderStatusEvent::query()->create([
                'work_order_id' => $workOrder->id,
                'from_status' => null,
                'to_status' => WorkOrderStatus::Anfrage->value,
                'user_id' => $creator?->id,
                'created_at' => now(),
            ]);

            WorkOrderCreated::dispatch($workOrder);

            return $workOrder;
        });
    }
}
