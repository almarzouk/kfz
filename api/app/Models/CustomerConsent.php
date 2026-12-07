<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\HasUuidV7;
use Database\Factories\CustomerConsentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Append-only consent history. Latest row per (customer, channel) wins.
 *
 * @property string $channel
 * @property bool $granted
 * @property string $source
 * @property string|null $proof
 * @property string|null $changed_by_type
 * @property string|null $changed_by_id
 * @property Carbon|null $created_at
 */
class CustomerConsent extends Model
{
    /** @use HasFactory<CustomerConsentFactory> */
    use BelongsToCompany, HasFactory, HasUuidV7;

    public $timestamps = false;

    protected $fillable = [
        'customer_id',
        'channel',
        'granted',
        'source',
        'proof',
        'changed_by_type',
        'changed_by_id',
        'created_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'granted' => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function save(array $options = []): bool
    {
        if ($this->exists) {
            return false;
        }

        return parent::save($options);
    }

    public function delete(): ?bool
    {
        return false;
    }

    public function forceDelete(): ?bool
    {
        return false;
    }
}
