<?php

namespace App\Domain\Automation\Support;

use App\Models\Communication;
use App\Models\Customer;
use Illuminate\Support\Carbon;

final class RateCapGate
{
    public function allows(Customer $customer, ?array $channelPolicy, ?Carbon $asOf = null): bool
    {
        $asOf ??= now();
        $max = (int) ($channelPolicy['max_msgs_per_customer_per_week'] ?? 2);

        if ($max <= 0) {
            return true;
        }

        $count = Communication::query()
            ->where('customer_id', $customer->id)
            ->where('direction', 'outbound')
            ->where('sent_by_type', 'automation')
            ->where('status', 'sent')
            ->where('created_at', '>=', $asOf->copy()->subDays(7))
            ->count();

        return $count < $max;
    }
}
