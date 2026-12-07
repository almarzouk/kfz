<?php

namespace App\Http\Controllers;

use App\Domain\WorkOrders\Actions\IssueQuoteApprovalLink;
use App\Models\WorkOrder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class WorkOrderApprovalLinkController extends Controller
{
    public function store(Request $request, WorkOrder $workOrder, IssueQuoteApprovalLink $issueQuoteApprovalLink): JsonResponse
    {
        $this->authorize('work_orders.update_status');

        $link = $issueQuoteApprovalLink->execute($workOrder, $request->user());

        return response()->json(['data' => $link]);
    }
}
