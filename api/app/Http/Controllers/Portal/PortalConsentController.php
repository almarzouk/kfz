<?php

namespace App\Http\Controllers\Portal;

use App\Domain\Crm\Actions\RecordConsent;
use App\Domain\Crm\Support\ConsentStateResolver;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Portal\Concerns\ResolvesPortalCustomer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class PortalConsentController extends Controller
{
    use ResolvesPortalCustomer;

    public function index(Request $request, ConsentStateResolver $consentStateResolver): JsonResponse
    {
        $account = $this->portalAccount($request);
        $customer = $account->customer;
        abort_if($customer === null, 404);

        return response()->json([
            'data' => $consentStateResolver->latestByChannel($customer),
        ]);
    }

    public function store(Request $request, RecordConsent $recordConsent): JsonResponse
    {
        $account = $this->portalAccount($request);
        $customer = $account->customer;
        abort_if($customer === null, 404);

        $validated = $request->validate([
            'channel' => ['required', Rule::in(ConsentStateResolver::channels())],
            'granted' => ['required', 'boolean'],
        ]);

        $recordConsent->executePortal($customer, $account, [
            'channel' => $validated['channel'],
            'granted' => $validated['granted'],
            'source' => 'portal',
        ]);

        return response()->json([
            'data' => app(ConsentStateResolver::class)->latestByChannel($customer->fresh() ?? $customer),
        ]);
    }
}
