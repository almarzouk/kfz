<?php

namespace App\Domain\Subscriptions\Actions;

use App\Models\CustomerSubscription;
use Illuminate\Support\Facades\DB;

final class CancelCustomerSubscription
{
    public function execute(CustomerSubscription $subscription, bool $fromPortal = false): CustomerSubscription
    {
        return DB::transaction(function () use ($subscription): CustomerSubscription {
            $noticeDays = (int) ($subscription->product_snapshot['cancellation_notice_days'] ?? 30);
            $cancelAt = now()->addDays($noticeDays)->startOfDay();

            $subscription->update([
                'status' => CustomerSubscription::STATUS_CANCELLED,
                'cancel_at' => $cancelAt->toDateString(),
                'cancelled_at' => now(),
            ]);

            return $subscription->fresh(['customer', 'vehicle', 'product']);
        });
    }
}
