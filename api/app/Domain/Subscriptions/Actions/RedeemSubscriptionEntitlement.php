<?php

namespace App\Domain\Subscriptions\Actions;

use App\Models\CustomerSubscription;
use App\Models\SubscriptionRedemption;
use App\Models\WorkOrder;
use App\Models\WorkOrderItem;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

final class RedeemSubscriptionEntitlement
{
    /**
     * @return array{redemption: SubscriptionRedemption, item: WorkOrderItem}
     */
    public function execute(
        CustomerSubscription $subscription,
        WorkOrder $workOrder,
        string $entitlementKey,
        string $title,
    ): array {
        if ($subscription->status !== CustomerSubscription::STATUS_ACTIVE) {
            throw new ConflictHttpException('Abo ist nicht aktiv.');
        }

        if ($subscription->customer_id !== $workOrder->customer_id) {
            throw new ConflictHttpException('Abo gehört nicht zu diesem Kunden.');
        }

        return DB::transaction(function () use ($subscription, $workOrder, $entitlementKey, $title): array {
            $periodStart = $subscription->current_period_start?->toDateString()
                ?? $subscription->started_at->toDateString();

            $allowed = $this->allowedQty($subscription, $entitlementKey);
            $used = SubscriptionRedemption::query()
                ->where('subscription_id', $subscription->id)
                ->where('entitlement_key', $entitlementKey)
                ->whereDate('period_start', $periodStart)
                ->count();

            if ($used >= $allowed) {
                throw new ConflictHttpException('Keine Abo-Einlösungen mehr in dieser Periode verfügbar.');
            }

            $item = WorkOrderItem::query()->create([
                'work_order_id' => $workOrder->id,
                'position' => (int) $workOrder->items()->max('position') + 1,
                'type' => WorkOrderItem::TYPE_FEE,
                'title' => $title,
                'description' => 'Im Abo enthalten',
                'qty' => 1,
                'unit' => 'Stk',
                'unit_price_cents' => 0,
                'vat_rate' => 19,
                'discount_percent' => 0,
                'approval_status' => WorkOrderItem::APPROVAL_NOT_REQUIRED,
            ]);

            $redemption = SubscriptionRedemption::query()->create([
                'subscription_id' => $subscription->id,
                'entitlement_key' => $entitlementKey,
                'work_order_item_id' => $item->id,
                'period_start' => $periodStart,
                'redeemed_at' => now(),
            ]);

            $item->update(['subscription_redemption_id' => $redemption->id]);

            return [
                'redemption' => $redemption,
                'item' => $item->fresh(),
            ];
        });
    }

    private function allowedQty(CustomerSubscription $subscription, string $entitlementKey): int
    {
        $entitlements = $subscription->product_snapshot['entitlements'] ?? [];

        foreach ($entitlements as $entitlement) {
            if (($entitlement['service_type'] ?? null) === $entitlementKey) {
                return max(0, (int) ($entitlement['qty'] ?? 0));
            }
        }

        return 0;
    }
}
