<?php

namespace App\Domain\Platform\Billing;

final class BillingStatus
{
    public const TRIALING = 'trialing';

    public const ACTIVE = 'active';

    public const PAST_DUE = 'past_due';

    public const SUSPENDED = 'suspended';

    public const CANCELLED = 'cancelled';

    /** @return list<string> */
    public static function all(): array
    {
        return [
            self::TRIALING,
            self::ACTIVE,
            self::PAST_DUE,
            self::SUSPENDED,
            self::CANCELLED,
        ];
    }
}
