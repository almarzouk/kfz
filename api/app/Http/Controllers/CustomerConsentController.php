<?php

namespace App\Http\Controllers;

use App\Domain\Crm\Actions\RecordConsent;
use App\Domain\Crm\Support\ConsentStateResolver;
use App\Http\Requests\Crm\StoreCustomerConsentRequest;
use App\Http\Resources\Crm\CustomerConsentResource;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class CustomerConsentController extends Controller
{
    public function index(Customer $customer, ConsentStateResolver $consentState): JsonResponse
    {
        $this->authorize('customers.view');

        return response()->json([
            'data' => [
                'latest' => $consentState->latestByChannel($customer),
                'history' => CustomerConsentResource::collection(
                    $consentState->historyFor($customer),
                )->resolve(),
            ],
        ]);
    }

    public function store(
        StoreCustomerConsentRequest $request,
        Customer $customer,
        RecordConsent $recordConsent,
    ): JsonResponse {
        $this->authorize('customers.update');

        /** @var User $user */
        $user = $request->user();

        /** @var array{channel: string, granted: bool, source: string, proof?: string|null} $payload */
        $payload = $request->validated();

        $consent = $recordConsent->execute($customer, $user, $payload);

        return response()->json([
            'data' => new CustomerConsentResource($consent),
        ], 201);
    }
}
