<?php

namespace App\Http\Controllers;

use App\Domain\Subscriptions\Actions\CancelCustomerSubscription;
use App\Domain\Subscriptions\Actions\CreateCustomerSubscription;
use App\Domain\Subscriptions\Actions\GenerateSepaPain008;
use App\Domain\Subscriptions\Actions\RedeemSubscriptionEntitlement;
use App\Http\Resources\Subscriptions\CustomerSubscriptionResource;
use App\Models\Company;
use App\Models\CustomerSubscription;
use App\Models\SubscriptionProduct;
use App\Models\WorkOrder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;

final class CustomerSubscriptionController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('subscriptions_customers.manage');

        $query = CustomerSubscription::query()->with(['customer', 'vehicle', 'product']);

        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->string('customer_id'));
        }

        return CustomerSubscriptionResource::collection($query->orderByDesc('started_at')->paginate(50));
    }

    public function store(Request $request, CreateCustomerSubscription $createSubscription): JsonResponse
    {
        $this->authorize('subscriptions_customers.manage');

        $validated = $request->validate([
            'product_id' => ['required', 'uuid', 'exists:subscription_products,id'],
            'customer_id' => ['required', 'uuid', 'exists:customers,id'],
            'vehicle_id' => ['nullable', 'uuid', 'exists:vehicles,id'],
            'payment' => ['nullable', 'array'],
            'payment.iban' => ['nullable', 'string'],
            'payment.mandate_ref' => ['nullable', 'string'],
        ]);

        $product = SubscriptionProduct::query()->findOrFail($validated['product_id']);
        $subscription = $createSubscription->execute($product, $validated);

        return (new CustomerSubscriptionResource($subscription->load(['customer', 'vehicle', 'product'])))
            ->response()
            ->setStatusCode(201);
    }

    public function cancel(CustomerSubscription $customerSubscription, CancelCustomerSubscription $cancel): CustomerSubscriptionResource
    {
        $this->authorize('subscriptions_customers.manage');

        return new CustomerSubscriptionResource(
            $cancel->execute($customerSubscription)->load(['customer', 'vehicle', 'product']),
        );
    }

    public function redeem(
        Request $request,
        CustomerSubscription $customerSubscription,
        RedeemSubscriptionEntitlement $redeem,
    ): JsonResponse {
        $this->authorize('subscriptions_customers.manage');

        $validated = $request->validate([
            'work_order_id' => ['required', 'uuid', 'exists:work_orders,id'],
            'entitlement_key' => ['required', 'string'],
            'title' => ['required', 'string', 'max:160'],
        ]);

        $workOrder = WorkOrder::query()->findOrFail($validated['work_order_id']);
        $result = $redeem->execute(
            $customerSubscription,
            $workOrder,
            $validated['entitlement_key'],
            $validated['title'],
        );

        return response()->json(['data' => $result], 201);
    }

    public function sepaExport(Request $request, GenerateSepaPain008 $generator): Response
    {
        $this->authorize('subscriptions_customers.manage');

        $validated = $request->validate([
            'collection_date' => ['nullable', 'date'],
        ]);

        $company = Company::query()->findOrFail(auth()->user()->company_id);
        $result = $generator->execute(
            $company,
            isset($validated['collection_date'])
                ? Carbon::parse($validated['collection_date'])
                : now()->addDays(5),
        );

        return response($result['xml'], 200, [
            'Content-Type' => 'application/xml',
            'Content-Disposition' => 'attachment; filename="'.$result['filename'].'"',
        ]);
    }
}
