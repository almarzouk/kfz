<?php

namespace App\Http\Controllers\Portal;

use App\Domain\Crm\Support\ConsentStateResolver;
use App\Domain\Crm\Support\CustomerDisplayName;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Portal\Concerns\ResolvesPortalCustomer;
use App\Models\PortalDeletionRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class PortalProfileController extends Controller
{
    use ResolvesPortalCustomer;

    public function show(Request $request, ConsentStateResolver $consentStateResolver): JsonResponse
    {
        $account = $this->portalAccount($request);
        $customer = $account->customer;
        abort_if($customer === null, 404);

        $pendingDeletion = PortalDeletionRequest::query()
            ->where('portal_account_id', $account->id)
            ->where('status', PortalDeletionRequest::STATUS_PENDING)
            ->latest('requested_at')
            ->first();

        return response()->json([
            'data' => [
                'account' => [
                    'id' => $account->id,
                    'email' => $account->email,
                    'name' => $account->name,
                ],
                'customer' => [
                    'id' => $customer->id,
                    'display_name' => CustomerDisplayName::for($customer),
                    'email' => $customer->email,
                    'phone' => $customer->phone,
                    'mobile' => $customer->mobile,
                    'preferred_channel' => $customer->preferred_channel,
                    'anonymized_at' => $customer->anonymized_at?->toIso8601String(),
                ],
                'consents' => $consentStateResolver->latestByChannel($customer),
                'deletion_request' => $pendingDeletion ? [
                    'id' => $pendingDeletion->id,
                    'status' => $pendingDeletion->status,
                    'requested_at' => $pendingDeletion->requested_at->toIso8601String(),
                ] : null,
            ],
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $account = $this->portalAccount($request);
        $customer = $account->customer;
        abort_if($customer === null, 404);

        $validated = $request->validate([
            'email' => ['sometimes', 'nullable', 'email', 'max:255'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:40'],
            'mobile' => ['sometimes', 'nullable', 'string', 'max:40'],
            'preferred_channel' => ['sometimes', 'nullable', 'in:email,sms,phone,whatsapp'],
        ]);

        $customer->update($validated);

        if (isset($validated['email']) && filled($validated['email'])) {
            $account->update([
                'email' => strtolower((string) $validated['email']),
                'name' => CustomerDisplayName::for($customer->fresh() ?? $customer),
            ]);
        }

        return $this->show($request, app(ConsentStateResolver::class));
    }
}
