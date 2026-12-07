<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\HasUuidV7;
use Database\Factories\PartFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property string $name
 * @property string|null $sku
 * @property bool $is_stocked
 * @property float|string $min_stock
 * @property bool $below_minimum_alerted
 */
class Part extends Model
{
    /** @use HasFactory<PartFactory> */
    use BelongsToCompany, HasFactory, HasUuidV7, SoftDeletes;

    protected $fillable = [
        'sku',
        'name',
        'category',
        'manufacturer',
        'oe_number',
        'alt_numbers',
        'ean',
        'unit',
        'vat_rate',
        'purchase_price_cents',
        'sale_price_cents',
        'is_stocked',
        'min_stock',
        'target_stock',
        'default_location_id',
        'supplier_id',
        'tecdoc_article_id',
        'notes',
        'active',
        'below_minimum_alerted',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'alt_numbers' => 'array',
            'vat_rate' => 'decimal:2',
            'purchase_price_cents' => 'integer',
            'sale_price_cents' => 'integer',
            'is_stocked' => 'boolean',
            'min_stock' => 'decimal:2',
            'target_stock' => 'decimal:2',
            'active' => 'boolean',
            'below_minimum_alerted' => 'boolean',
        ];
    }

    /** @return BelongsTo<StockLocation, $this> */
    public function defaultLocation(): BelongsTo
    {
        return $this->belongsTo(StockLocation::class, 'default_location_id');
    }

    /** @return BelongsTo<Supplier, $this> */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /** @return HasMany<StockMovement, $this> */
    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }
}
