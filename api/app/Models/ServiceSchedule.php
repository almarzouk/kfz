<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\HasUuidV7;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property string $service_type
 * @property Carbon|null $last_done_at
 * @property int|null $last_done_km
 * @property int|null $interval_months
 * @property int|null $interval_km
 * @property Carbon|null $next_due_at
 * @property int|null $next_due_km
 * @property string|null $forecast_km_per_day
 * @property string $source
 */
class ServiceSchedule extends Model
{
    use BelongsToCompany, HasUuidV7;

    public const SOURCE_DEFAULT = 'default';

    public const SOURCE_MANUAL = 'manual';

    protected $fillable = [
        'vehicle_id',
        'service_type',
        'last_done_at',
        'last_done_km',
        'interval_months',
        'interval_km',
        'next_due_at',
        'next_due_km',
        'forecast_km_per_day',
        'source',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'last_done_at' => 'date',
            'next_due_at' => 'date',
        ];
    }

    /** @return BelongsTo<Vehicle, $this> */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }
}
