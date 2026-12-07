<?php

use App\Domain\Crm\Support\CustomerDisplayName;
use App\Models\Company;
use App\Models\Customer;
use App\Models\PortalAccount;

function actingAsPortal(Company $company, Customer $customer): PortalAccount
{
    return withTenant($company, function () use ($company, $customer): PortalAccount {
        $account = PortalAccount::factory()->create([
            'company_id' => $company->id,
            'customer_id' => $customer->id,
            'email' => $customer->email ?? 'portal@example.com',
            'name' => CustomerDisplayName::for($customer),
        ]);

        test()->actingAs($account, 'portal');

        return $account;
    });
}
