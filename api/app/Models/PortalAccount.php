<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\HasUuidV7;
use Database\Factories\PortalAccountFactory;
use Illuminate\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property string $email
 * @property string|null $name
 * @property Carbon|null $last_login_at
 */
class PortalAccount extends Model implements AuthenticatableContract
{
    /** @use HasFactory<PortalAccountFactory> */
    use Authenticatable, BelongsToCompany, HasFactory, HasUuidV7;

    protected $fillable = [
        'customer_id',
        'email',
        'name',
        'last_login_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'last_login_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** @return HasMany<PortalToken, $this> */
    public function tokens(): HasMany
    {
        return $this->hasMany(PortalToken::class);
    }

    /** @return HasMany<PortalDeletionRequest, $this> */
    public function deletionRequests(): HasMany
    {
        return $this->hasMany(PortalDeletionRequest::class);
    }
}
