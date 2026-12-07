<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Portal\Concerns\ResolvesPortalCustomer;
use App\Models\WorkOrder;
use App\Models\WorkOrderMedia;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

final class PortalMediaController extends Controller
{
    use ResolvesPortalCustomer;

    public function download(Request $request, WorkOrderMedia $workOrderMedia)
    {
        $account = $this->portalAccount($request);

        $workOrder = WorkOrder::query()->findOrFail($workOrderMedia->work_order_id);
        if ($workOrder->customer_id !== $account->customer_id) {
            abort(404);
        }

        if (! $workOrderMedia->share_with_customer) {
            abort(404);
        }

        return Storage::disk($workOrderMedia->disk)->download(
            $workOrderMedia->path,
            $workOrderMedia->original_filename,
        );
    }
}
