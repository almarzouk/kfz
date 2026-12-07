<?php

namespace App\Http\Controllers;

use App\Http\Resources\Subscriptions\SubscriptionProductResource;
use App\Models\SubscriptionProduct;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class SubscriptionProductController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $this->authorize('subscriptions_customers.manage');

        return SubscriptionProductResource::collection(
            SubscriptionProduct::query()->orderBy('name')->get(),
        );
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize('subscriptions_customers.manage');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string'],
            'price_cents' => ['required', 'integer', 'min:0'],
            'interval' => ['required', 'in:monthly,yearly'],
            'entitlements' => ['required', 'array', 'min:1'],
            'entitlements.*.service_type' => ['required', 'string'],
            'entitlements.*.qty' => ['required', 'integer', 'min:1'],
            'terms' => ['nullable', 'string'],
            'cancellation_notice_days' => ['nullable', 'integer', 'min:1', 'max:365'],
        ]);

        $product = SubscriptionProduct::query()->create($validated);

        return (new SubscriptionProductResource($product))->response()->setStatusCode(201);
    }
}
