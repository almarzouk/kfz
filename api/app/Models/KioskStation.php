<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\HasUuidV7;
use Database\Factories\KioskStationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property string $name
 * @property string|null $token_hash
 * @property string|null $pairing_code_hash
 * @property Carbon|null $pairing_expires_at
 * @property Carbon|null $paired_at
 * @property Carbon|null $last_seen_at
 * @property Carbon|null $revoked_at
 */
class KioskStation extends Model
{
    /** @use HasFactory<KioskStationFactory> */
    use BelongsToCompany, HasFactory, HasUuidV7;

    protected $fillable = [
        'name',
        'token_hash',
        'pairing_code_hash',
        'pairing_expires_at',
        'paired_at',
        'last_seen_at',
        'revoked_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'pairing_expires_at' => 'datetime',
            'paired_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function isActive(): bool
    {
        return $this->revoked_at === null && $this->token_hash !== null;
    }

    public function isPairingPending(): bool
    {
        return $this->token_hash === null
            && $this->pairing_code_hash !== null
            && $this->pairing_expires_at !== null
            && $this->pairing_expires_at->isFuture();
    }

    /** @return BelongsTo<Company, $this> */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
