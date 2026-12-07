<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\HasUuidV7;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubscriptionRedemption extends Model
{
    use BelongsToCompany, HasUuidV7;

    public $timestamps = false;

    protected $fillable = [
        'subscription_id',
        'entitlement_key',
        'work_order_item_id',
        'period_start',
        'redeemed_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'redeemed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<CustomerSubscription, $this> */
    public function subscription(): BelongsTo
    {
        return $this->belongsTo(CustomerSubscription::class, 'subscription_id');
    }

    /** @return BelongsTo<WorkOrderItem, $this> */
    public function workOrderItem(): BelongsTo
    {
        return $this->belongsTo(WorkOrderItem::class);
    }
}
