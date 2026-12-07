<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\HasUuidV7;
use Database\Factories\TireStorageFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property string $season
 * @property array<int, array<string, mixed>> $wheels
 * @property string|null $location_code
 * @property string $label_token
 * @property Carbon $stored_at
 * @property Carbon|null $retrieved_at
 */
class TireStorage extends Model
{
    /** @use HasFactory<TireStorageFactory> */
    use BelongsToCompany, HasFactory, HasUuidV7;

    public const SEASON_SOMMER = 'sommer';

    public const SEASON_WINTER = 'winter';

    protected $fillable = [
        'customer_id',
        'vehicle_id',
        'work_order_id',
        'season',
        'wheels',
        'location_code',
        'fee_cents',
        'photos_media_ids',
        'label_token',
        'stored_at',
        'retrieved_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'wheels' => 'array',
            'photos_media_ids' => 'array',
            'fee_cents' => 'integer',
            'stored_at' => 'date',
            'retrieved_at' => 'date',
        ];
    }

    public function status(): string
    {
        return $this->retrieved_at === null ? 'eingelagert' : 'ausgelagert';
    }

    public function isStored(): bool
    {
        return $this->retrieved_at === null;
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** @return BelongsTo<Vehicle, $this> */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    /** @return BelongsTo<WorkOrder, $this> */
    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(WorkOrder::class);
    }
}
