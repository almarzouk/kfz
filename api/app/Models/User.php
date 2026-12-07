<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\HasUuidV7;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property Carbon|null $last_login_at
 * @property Carbon|null $disabled_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use Auditable, BelongsToCompany, HasApiTokens, HasFactory, HasRoles, HasUuidV7, Notifiable, SoftDeletes;

    /** @return list<string> */
    public function auditMaskedAttributes(): array
    {
        return [
            'password',
            'totp_secret',
        ];
    }

    protected $fillable = [
        'company_id',
        'name',
        'email',
        'password',
        'phone',
        'locale',
        'totp_secret',
        'totp_confirmed_at',
        'invited_at',
        'joined_at',
        'last_login_at',
        'disabled_at',
    ];

    protected $hidden = [
        'password',
        'totp_secret',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'totp_confirmed_at' => 'datetime',
            'invited_at' => 'datetime',
            'joined_at' => 'datetime',
            'last_login_at' => 'datetime',
            'disabled_at' => 'datetime',
            'is_demo' => 'boolean',
        ];
    }

    /** @return BelongsTo<Company, $this> */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function hasTotpEnabled(): bool
    {
        return $this->totp_secret !== null && $this->totp_confirmed_at !== null;
    }

    public function isDisabled(): bool
    {
        return $this->disabled_at !== null;
    }
}
