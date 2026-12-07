<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\HasUuidV7;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $km
 * @property string $source
 * @property Carbon $recorded_at
 */
class MileageLog extends Model
{
    use BelongsToCompany, HasUuidV7;

    public const SOURCE_RECEPTION = 'reception';

    public const SOURCE_INVOICE = 'invoice';

    public const SOURCE_PORTAL = 'portal';

    public const SOURCE_MANUAL = 'manual';

    protected $fillable = [
        'vehicle_id',
        'km',
        'recorded_at',
        'source',
        'recorded_by',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'recorded_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Vehicle, $this> */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    /** @return BelongsTo<User, $this> */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
