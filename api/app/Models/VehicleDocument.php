<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\HasUuidV7;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $title
 * @property string $category
 * @property string $disk
 * @property string $path
 * @property string $original_filename
 * @property string $mime_type
 * @property int $size_bytes
 */
class VehicleDocument extends Model
{
    use BelongsToCompany, HasUuidV7;

    public const CATEGORY_FAHRZEUGSCHEIN = 'fahrzeugschein';

    public const CATEGORY_HU_BERICHT = 'hu_bericht';

    public const CATEGORY_ANNAHMEPROTOKOLL = 'annahmeprotokoll';

    public const CATEGORY_OTHER = 'other';

    protected $fillable = [
        'vehicle_id',
        'title',
        'category',
        'disk',
        'path',
        'original_filename',
        'mime_type',
        'size_bytes',
        'uploaded_by',
    ];

    /** @return BelongsTo<Vehicle, $this> */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    /** @return BelongsTo<User, $this> */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
