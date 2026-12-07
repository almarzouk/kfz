<?php

namespace App\Domain\WorkOrders\Actions;

use App\Models\WorkOrder;

final class UpdateWorkOrder
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function execute(WorkOrder $workOrder, array $payload): WorkOrder
    {
        $workOrder->update([
            'priority' => $payload['priority'] ?? $workOrder->priority,
            'source' => $payload['source'] ?? $workOrder->source,
            'scheduled_at' => array_key_exists('scheduled_at', $payload) ? $payload['scheduled_at'] : $workOrder->scheduled_at,
            'due_at' => array_key_exists('due_at', $payload) ? $payload['due_at'] : $workOrder->due_at,
            'customer_wishes' => array_key_exists('customer_wishes', $payload) ? $payload['customer_wishes'] : $workOrder->customer_wishes,
            'internal_notes' => array_key_exists('internal_notes', $payload) ? $payload['internal_notes'] : $workOrder->internal_notes,
        ]);

        $workOrder->refresh();

        return $workOrder;
    }
}
