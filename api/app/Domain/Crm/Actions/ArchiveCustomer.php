<?php

namespace App\Domain\Crm\Actions;

use App\Models\Customer;

final class ArchiveCustomer
{
    public function execute(Customer $customer): Customer
    {
        $customer->update([
            'archived_at' => now(),
        ]);

        return $customer->fresh() ?? $customer;
    }
}
