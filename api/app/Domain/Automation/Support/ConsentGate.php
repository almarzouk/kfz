<?php

namespace App\Domain\Automation\Support;

use App\Domain\Crm\Support\ConsentStateResolver;
use App\Models\Customer;

final class ConsentGate
{
    public function __construct(private readonly ConsentStateResolver $consentStateResolver) {}

    /** @param array<string, mixed>|null $params */
    public function allows(Customer $customer, ?array $params): bool
    {
        $channel = (string) ($params['channel'] ?? 'email');

        return match ($channel) {
            'sms', 'whatsapp' => $this->consentStateResolver->isGranted($customer, 'sms'),
            'email' => filled($customer->email),
            default => true,
        };
    }

    /** @param array<string, mixed>|null $params */
    public function skipReason(Customer $customer, ?array $params): string
    {
        $channel = (string) ($params['channel'] ?? 'email');

        if ($channel === 'email' && ! filled($customer->email)) {
            return 'no_email';
        }

        return 'no_consent';
    }
}
