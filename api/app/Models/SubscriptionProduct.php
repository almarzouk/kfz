<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\HasUuidV7;
use Database\Factories\SubscriptionProductFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string $name
 * @property int $price_cents
 * @property string $interval
 * @property array<int, array<string, mixed>> $entitlements
 * @property int $cancellation_notice_days
 */
class SubscriptionProduct extends Model
{
    /** @use HasFactory<SubscriptionProductFactory> */
    use BelongsToCompany, HasFactory, HasUuidV7;

    protected $fillable = [
        'name',
        'description',
        'price_cents',
        'interval',
        'entitlements',
        'terms',
        'cancellation_notice_days',
        'active',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'price_cents' => 'integer',
            'entitlements' => 'array',
            'cancellation_notice_days' => 'integer',
            'active' => 'boolean',
        ];
    }

    /** @return HasMany<CustomerSubscription, $this> */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(CustomerSubscription::class, 'product_id');
    }
}
