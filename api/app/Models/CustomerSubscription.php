<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\HasUuidV7;
use Database\Factories\CustomerSubscriptionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property string $status
 * @property array<string, mixed> $product_snapshot
 * @property array<string, mixed>|null $payment
 * @property Carbon $started_at
 * @property Carbon|null $current_period_start
 * @property Carbon|null $current_period_end
 * @property Carbon|null $cancel_at
 */
class CustomerSubscription extends Model
{
    /** @use HasFactory<CustomerSubscriptionFactory> */
    use BelongsToCompany, HasFactory, HasUuidV7;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_PAUSED = 'paused';

    public const STATUS_PAST_DUE = 'past_due';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_ENDED = 'ended';

    protected $fillable = [
        'customer_id',
        'vehicle_id',
        'product_id',
        'product_snapshot',
        'status',
        'started_at',
        'current_period_start',
        'current_period_end',
        'cancel_at',
        'cancelled_at',
        'payment',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'product_snapshot' => 'array',
            'payment' => 'array',
            'started_at' => 'date',
            'current_period_start' => 'date',
            'current_period_end' => 'date',
            'cancel_at' => 'date',
            'cancelled_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** @return BelongsTo<Vehicle, $this> */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    /** @return BelongsTo<SubscriptionProduct, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(SubscriptionProduct::class, 'product_id');
    }

    /** @return HasMany<SubscriptionRedemption, $this> */
    public function redemptions(): HasMany
    {
        return $this->hasMany(SubscriptionRedemption::class, 'subscription_id');
    }
}
