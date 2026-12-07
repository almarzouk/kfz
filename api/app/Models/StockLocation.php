<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\HasUuidV7;
use Database\Factories\StockLocationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockLocation extends Model
{
    /** @use HasFactory<StockLocationFactory> */
    use BelongsToCompany, HasFactory, HasUuidV7;

    protected $fillable = [
        'code',
        'name',
        'sort',
    ];

    /** @return HasMany<StockLevel, $this> */
    public function levels(): HasMany
    {
        return $this->hasMany(StockLevel::class, 'location_id');
    }
}
