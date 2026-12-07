<?php

namespace App\Models;

use App\Models\Concerns\HasUuidV7;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $hsn
 * @property string $tsn
 * @property string|null $brand
 * @property string|null $model
 * @property string|null $variant
 * @property string|null $fuel_type
 * @property int|null $power_kw
 * @property string|null $engine_code
 */
class KbaType extends Model
{
    use HasUuidV7;

    protected $fillable = [
        'hsn',
        'tsn',
        'brand',
        'model',
        'variant',
        'fuel_type',
        'power_kw',
        'engine_code',
    ];
}
