<?php

namespace App\Models;

use App\Models\Concerns\HasUuidV7;
use Database\Factories\CompanyFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Laravel\Cashier\Billable;

/**
 * @property array<string, mixed>|null $settings
 * @property array<string, mixed>|null $address
 * @property array<string, mixed>|null $limits_override
 * @property Carbon|null $trial_ends_at
 * @property Carbon|null $onboarded_at
 * @property Carbon|null $suspended_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Company extends Model
{
    /** @use HasFactory<CompanyFactory> */
    use Billable, HasFactory, HasUuidV7;

    protected $fillable = [
        'name',
        'legal_name',
        'slug',
        'plan_id',
        'address',
        'phone',
        'email',
        'website',
        'tax_number',
        'vat_id',
        'is_kleinunternehmer',
        'stripe_id',
        'stripe_subscription_id',
        'pm_type',
        'pm_last_four',
        'billing_cycle',
        'billing_status',
        'trial_ends_at',
        'onboarded_at',
        'suspended_at',
        'settings',
        'limits_override',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'trial_ends_at' => 'datetime',
            'onboarded_at' => 'datetime',
            'suspended_at' => 'datetime',
            'settings' => 'array',
            'address' => 'array',
            'limits_override' => 'array',
            'is_kleinunternehmer' => 'boolean',
        ];
    }

    /** @return BelongsTo<Plan, $this> */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    /** @return HasMany<User, $this> */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function isSuspended(): bool
    {
        return $this->billing_status === 'suspended' || $this->suspended_at !== null;
    }

    public function isPastDue(): bool
    {
        return $this->billing_status === 'past_due';
    }
}
