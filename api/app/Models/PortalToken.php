<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\HasUuidV7;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property string $token
 * @property string $purpose
 * @property Carbon $expires_at
 * @property Carbon|null $consumed_at
 */
class PortalToken extends Model
{
    use BelongsToCompany, HasUuidV7;

    public const PURPOSE_LOGIN = 'login';

    public const PURPOSE_INVITE = 'invite';

    public $timestamps = false;

    protected $fillable = [
        'portal_account_id',
        'token',
        'purpose',
        'expires_at',
        'consumed_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'consumed_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function isValid(?Carbon $asOf = null): bool
    {
        $asOf ??= now();

        return $this->consumed_at === null && $this->expires_at->greaterThan($asOf);
    }

    /** @return BelongsTo<PortalAccount, $this> */
    public function portalAccount(): BelongsTo
    {
        return $this->belongsTo(PortalAccount::class);
    }
}
