<?php

namespace App\Http\Controllers\Portal;

use App\Domain\Subscriptions\Actions\CancelCustomerSubscription;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Portal\Concerns\ResolvesPortalCustomer;
use App\Http\Resources\Subscriptions\CustomerSubscriptionResource;
use App\Models\CustomerSubscription;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class PortalSubscriptionController extends Controller
{
    use ResolvesPortalCustomer;

    public function index(Request $request): AnonymousResourceCollection
    {
        $account = $this->portalAccount($request);

        return CustomerSubscriptionResource::collection(
            CustomerSubscription::query()
                ->with(['vehicle', 'product'])
                ->where('customer_id', $account->customer_id)
                ->orderByDesc('started_at')
                ->get(),
        );
    }

    public function cancel(
        Request $request,
        CustomerSubscription $customerSubscription,
        CancelCustomerSubscription $cancel,
    ): JsonResponse {
        $account = $this->portalAccount($request);

        if ($customerSubscription->customer_id !== $account->customer_id) {
            abort(404);
        }

        $subscription = $cancel->execute($customerSubscription, fromPortal: true);

        return response()->json([
            'data' => new CustomerSubscriptionResource($subscription),
            'message' => 'Kündigung eingegangen. Ihr Abo endet am '.$subscription->cancel_at?->format('d.m.Y').'.',
        ]);
    }
}
