<?php

namespace App\Http\Controllers\Portal\Concerns;

use App\Models\BillingDocument;
use App\Models\PortalAccount;
use App\Models\Vehicle;
use Illuminate\Http\Request;

trait ResolvesPortalCustomer
{
    protected function portalAccount(Request $request): PortalAccount
    {
        /** @var PortalAccount $account */
        $account = $request->user('portal');
        $account->loadMissing('customer');

        return $account;
    }

    protected function authorizePortalVehicle(PortalAccount $account, Vehicle $vehicle): void
    {
        if ($vehicle->customer_id !== $account->customer_id) {
            abort(404);
        }
    }

    protected function authorizePortalBillingDocument(PortalAccount $account, BillingDocument $billingDocument): void
    {
        if ($billingDocument->customer_id !== $account->customer_id || $billingDocument->isDraft()) {
            abort(404);
        }
    }
}
