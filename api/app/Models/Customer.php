<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\HasUuidV7;
use Database\Factories\CustomerFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property string $type
 * @property array<int, string>|null $tags
 * @property array<string, mixed>|null $address
 * @property Carbon|null $portal_invited_at
 * @property Carbon|null $archived_at
 * @property Carbon|null $anonymized_at
 * @property Carbon|null $deleted_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Customer extends Model
{
    /** @use HasFactory<CustomerFactory> */
    use Auditable, BelongsToCompany, HasFactory, HasUuidV7, SoftDeletes;

    protected $fillable = [
        'type',
        'salutation',
        'first_name',
        'last_name',
        'company_name',
        'contact_person',
        'email',
        'phone',
        'mobile',
        'address',
        'preferred_channel',
        'tags',
        'e_invoice_format',
        'leitweg_id',
        'vat_id',
        'debitor_account',
        'notes',
        'source',
        'external_id',
        'portal_invited_at',
        'archived_at',
        'anonymized_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'address' => 'array',
            'tags' => 'array',
            'portal_invited_at' => 'datetime',
            'archived_at' => 'datetime',
            'anonymized_at' => 'datetime',
        ];
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    /** @return HasMany<Vehicle, $this> */
    public function vehicles(): HasMany
    {
        return $this->hasMany(Vehicle::class);
    }

    /** @return HasMany<WorkOrder, $this> */
    public function workOrders(): HasMany
    {
        return $this->hasMany(WorkOrder::class);
    }

    /** @return HasMany<CustomerConsent, $this> */
    public function consents(): HasMany
    {
        return $this->hasMany(CustomerConsent::class);
    }

    /** @return HasMany<Communication, $this> */
    public function communications(): HasMany
    {
        return $this->hasMany(Communication::class);
    }
}
