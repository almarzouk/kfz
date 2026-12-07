<?php

namespace App\Models;

use App\Models\Concerns\HasUuidV7;
use Database\Factories\PlanFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string $key
 * @property string $name
 * @property int $price_monthly_cents
 * @property int|null $price_yearly_cents
 * @property bool $is_public
 * @property int $sort
 * @property array<string, int|null> $limits
 */
class Plan extends Model
{
    /** @use HasFactory<PlanFactory> */
    use HasFactory, HasUuidV7;

    protected $fillable = [
        'key',
        'name',
        'price_monthly_cents',
        'price_yearly_cents',
        'limits',
        'stripe_price_monthly',
        'stripe_price_yearly',
        'is_public',
        'sort',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'limits' => 'array',
            'is_public' => 'boolean',
        ];
    }

    /** @return HasMany<PlanFeature, $this> */
    public function planFeatures(): HasMany
    {
        return $this->hasMany(PlanFeature::class);
    }
}
