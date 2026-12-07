<?php

namespace App\Domain\Crm\Support;

use App\Models\Customer;

final class CustomerDisplayName
{
    public static function for(Customer $customer): string
    {
        if ($customer->type === 'business' && filled($customer->company_name)) {
            return trim((string) $customer->company_name);
        }

        $parts = array_filter([
            $customer->salutation,
            $customer->first_name,
            $customer->last_name,
        ], fn (?string $part): bool => filled($part));

        if ($parts !== []) {
            return implode(' ', $parts);
        }

        if (filled($customer->company_name)) {
            return trim((string) $customer->company_name);
        }

        if (filled($customer->email)) {
            return (string) $customer->email;
        }

        return 'Unbenannter Kunde';
    }
}
