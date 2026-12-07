<?php

namespace App\Domain\WorkOrders\Actions;

use App\Models\WorkOrderItem;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

final class DeleteWorkOrderItem
{
    public function __construct(
        private readonly RecalculateWorkOrderTotals $recalculateTotals,
    ) {}

    public function execute(WorkOrderItem $item): void
    {
        if ($item->isApprovalLocked()) {
            throw new ConflictHttpException('Genehmigte Positionen können nicht gelöscht werden.');
        }

        $workOrder = $item->workOrder()->firstOrFail();
        $item->delete();
        $this->recalculateTotals->execute($workOrder);
    }
}
