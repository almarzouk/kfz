<?php

namespace App\Domain\WorkOrders\Qc;

use App\Models\WorkOrder;
use App\Models\WorkOrderTask;
use Illuminate\Support\Facades\DB;

final class ApplyQcChecklistTemplate
{
    public function execute(WorkOrder $workOrder): void
    {
        $alreadyApplied = WorkOrderTask::query()
            ->where('work_order_id', $workOrder->id)
            ->where('source', WorkOrderTask::SOURCE_QC_TEMPLATE)
            ->exists();

        if ($alreadyApplied) {
            return;
        }

        DB::transaction(function () use ($workOrder): void {
            $now = now();

            foreach (QcChecklistTemplate::defaultTitles() as $title) {
                WorkOrderTask::query()->create([
                    'work_order_id' => $workOrder->id,
                    'title' => $title,
                    'source' => WorkOrderTask::SOURCE_QC_TEMPLATE,
                    'created_at' => $now,
                ]);
            }
        });
    }
}
