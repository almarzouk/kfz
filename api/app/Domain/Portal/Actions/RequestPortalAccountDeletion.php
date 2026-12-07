<?php

namespace App\Domain\Portal\Actions;

use App\Models\PortalAccount;
use App\Models\PortalDeletionRequest;
use Illuminate\Validation\ValidationException;

final class RequestPortalAccountDeletion
{
    public function execute(PortalAccount $account, ?string $reason = null): PortalDeletionRequest
    {
        $pending = PortalDeletionRequest::query()
            ->where('portal_account_id', $account->id)
            ->where('status', PortalDeletionRequest::STATUS_PENDING)
            ->exists();

        if ($pending) {
            throw ValidationException::withMessages([
                'deletion' => ['Es liegt bereits ein offener Löschantrag vor.'],
            ]);
        }

        return PortalDeletionRequest::query()->create([
            'company_id' => $account->company_id,
            'portal_account_id' => $account->id,
            'customer_id' => $account->customer_id,
            'status' => PortalDeletionRequest::STATUS_PENDING,
            'reason' => $reason,
            'requested_at' => now(),
        ]);
    }
}
