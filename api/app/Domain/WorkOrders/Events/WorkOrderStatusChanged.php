<?php

namespace App\Domain\WorkOrders\Events;

use App\Domain\WorkOrders\States\WorkOrderStatus;
use App\Models\WorkOrder;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class WorkOrderStatusChanged
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly WorkOrder $workOrder,
        public readonly ?WorkOrderStatus $from,
        public readonly WorkOrderStatus $to,
    ) {}
}
