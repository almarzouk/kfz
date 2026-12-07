<?php

namespace App\Domain\WorkOrders\Listeners;

use App\Domain\WorkOrders\Events\WorkOrderStatusChanged;
use App\Domain\WorkOrders\Qc\ApplyQcChecklistTemplate;
use App\Domain\WorkOrders\States\WorkOrderStatus;

final class ApplyQcChecklistOnStatusTransition
{
    public function __construct(
        private readonly ApplyQcChecklistTemplate $applyQcChecklist,
    ) {}

    public function handle(WorkOrderStatusChanged $event): void
    {
        if ($event->to !== WorkOrderStatus::Qualitaetskontrolle) {
            return;
        }

        $this->applyQcChecklist->execute($event->workOrder);
    }
}
