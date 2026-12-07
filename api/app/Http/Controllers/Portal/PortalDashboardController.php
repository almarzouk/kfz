<?php

namespace App\Http\Controllers\Portal;

use App\Domain\Billing\States\BillingDocumentStatus;
use App\Domain\Billing\States\BillingDocumentType;
use App\Domain\Crm\Support\ConsentStateResolver;
use App\Domain\Crm\Support\CustomerDisplayName;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Portal\Concerns\ResolvesPortalCustomer;
use App\Models\BillingDocument;
use App\Models\PortalDeletionRequest;
use App\Models\Vehicle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class PortalDashboardController extends Controller
{
    use ResolvesPortalCustomer;

    public function __invoke(Request $request): JsonResponse
    {
        $account = $this->portalAccount($request);
        $customer = $account->customer;

        abort_if($customer === null, 404);

        $vehiclesCount = Vehicle::query()->where('customer_id', $customer->id)->count();
        $openInvoices = BillingDocument::query()
            ->where('customer_id', $customer->id)
            ->where('status', '!=', BillingDocumentStatus::Draft->value)
            ->whereIn('type', [
                BillingDocumentType::Invoice->value,
                BillingDocumentType::PaymentReminder->value,
                BillingDocumentType::DunningNotice->value,
            ])
            ->whereNotIn('status', [
                BillingDocumentStatus::Paid->value,
                BillingDocumentStatus::Cancelled->value,
            ])
            ->count();

        $pendingDeletion = PortalDeletionRequest::query()
            ->where('portal_account_id', $account->id)
            ->where('status', PortalDeletionRequest::STATUS_PENDING)
            ->exists();

        return response()->json([
            'data' => [
                'customer_name' => CustomerDisplayName::for($customer),
                'vehicles_count' => $vehiclesCount,
                'open_invoices_count' => $openInvoices,
                'pending_deletion_request' => $pendingDeletion,
                'consents' => app(ConsentStateResolver::class)->latestByChannel($customer),
            ],
        ]);
    }
}
