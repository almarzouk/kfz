<?php

namespace App\Domain\WorkOrders\Events;

use App\Models\WorkOrder;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class WorkOrderCompleted
{
    use Dispatchable, SerializesModels;

    public function __construct(public readonly WorkOrder $workOrder) {}
}
