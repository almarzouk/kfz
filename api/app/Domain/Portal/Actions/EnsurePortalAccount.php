<?php

namespace App\Domain\Portal\Actions;

use App\Domain\Crm\Support\CustomerDisplayName;
use App\Models\Customer;
use App\Models\PortalAccount;
use Illuminate\Validation\ValidationException;

final class EnsurePortalAccount
{
    public function execute(Customer $customer): PortalAccount
    {
        if (! filled($customer->email)) {
            throw ValidationException::withMessages([
                'email' => ['Für das Kundenportal ist eine E-Mail-Adresse erforderlich.'],
            ]);
        }

        $existing = PortalAccount::query()
            ->where('customer_id', $customer->id)
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        return PortalAccount::query()->create([
            'company_id' => $customer->company_id,
            'customer_id' => $customer->id,
            'email' => strtolower((string) $customer->email),
            'name' => CustomerDisplayName::for($customer),
        ]);
    }
}
