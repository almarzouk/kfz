<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\HasUuidV7;
use Database\Factories\VehicleFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property string $plate
 * @property string|null $vin
 * @property string|null $hsn
 * @property string|null $tsn
 * @property string|null $brand
 * @property string|null $model
 * @property string|null $variant
 * @property Carbon|null $first_registration
 * @property string|null $fuel_type
 * @property string|null $engine_code
 * @property int|null $power_kw
 * @property string|null $transmission
 * @property string|null $color
 * @property Carbon|null $next_hu_at
 * @property string|null $tire_size_front
 * @property string|null $tire_size_rear
 * @property string|null $oil_spec
 * @property Carbon|null $battery_installed_at
 * @property string|null $notes
 * @property string $status
 */
class Vehicle extends Model
{
    /** @use HasFactory<VehicleFactory> */
    use Auditable, BelongsToCompany, HasFactory, HasUuidV7, SoftDeletes;

    protected $fillable = [
        'customer_id',
        'plate',
        'vin',
        'hsn',
        'tsn',
        'brand',
        'model',
        'variant',
        'first_registration',
        'fuel_type',
        'engine_code',
        'power_kw',
        'transmission',
        'color',
        'next_hu_at',
        'tire_size_front',
        'tire_size_rear',
        'oil_spec',
        'battery_installed_at',
        'notes',
        'status',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'first_registration' => 'date',
            'next_hu_at' => 'date',
            'battery_installed_at' => 'date',
        ];
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** @return HasMany<WorkOrder, $this> */
    public function workOrders(): HasMany
    {
        return $this->hasMany(WorkOrder::class);
    }

    /** @return HasMany<MileageLog, $this> */
    public function mileageLogs(): HasMany
    {
        return $this->hasMany(MileageLog::class);
    }

    /** @return HasMany<VehicleOwnershipTransfer, $this> */
    public function ownershipTransfers(): HasMany
    {
        return $this->hasMany(VehicleOwnershipTransfer::class);
    }

    /** @return HasMany<VehicleDocument, $this> */
    public function documents(): HasMany
    {
        return $this->hasMany(VehicleDocument::class);
    }
}
