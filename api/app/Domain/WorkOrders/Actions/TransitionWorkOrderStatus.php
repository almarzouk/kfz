<?php

namespace App\Domain\WorkOrders\Actions;

use App\Domain\WorkOrders\Events\WorkOrderStatusChanged;
use App\Domain\WorkOrders\Exceptions\WorkOrderTransitionException;
use App\Domain\WorkOrders\States\WorkOrderStatus;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderStatusEvent;
use Illuminate\Support\Facades\DB;

final class TransitionWorkOrderStatus
{
    public function execute(
        WorkOrder $workOrder,
        WorkOrderStatus $to,
        ?User $actor = null,
        ?string $note = null,
    ): WorkOrder {
        $from = WorkOrderStatus::tryFrom($workOrder->status);

        if ($from === null || ! $from->canTransitionTo($to)) {
            throw WorkOrderTransitionException::illegal($workOrder->status, $to->value);
        }

        return DB::transaction(function () use ($workOrder, $from, $to, $actor, $note): WorkOrder {
            $attributes = ['status' => $to->value];

            if ($to === WorkOrderStatus::Abgeschlossen) {
                $attributes['completed_at'] = now();
            }

            $workOrder->update($attributes);

            WorkOrderStatusEvent::query()->create([
                'work_order_id' => $workOrder->id,
                'from_status' => $from->value,
                'to_status' => $to->value,
                'user_id' => $actor?->id,
                'note' => $note,
                'created_at' => now(),
            ]);

            $workOrder->refresh();

            WorkOrderStatusChanged::dispatch($workOrder, $from, $to);

            return $workOrder;
        });
    }
}
