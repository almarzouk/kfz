<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\HasUuidV7;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $type
 * @property float|string $qty
 */
class StockMovement extends Model
{
    use BelongsToCompany, HasUuidV7;

    public const UPDATED_AT = null;

    public const TYPE_GOODS_IN = 'goods_in';

    public const TYPE_CONSUMPTION = 'consumption';

    public const TYPE_CORRECTION = 'correction';

    public const TYPE_TRANSFER = 'transfer';

    public const TYPE_INVENTORY_COUNT = 'inventory_count';

    public const TYPE_RETURN = 'return';

    protected $fillable = [
        'part_id',
        'location_id',
        'type',
        'qty',
        'work_order_item_id',
        'reference',
        'unit_cost_cents',
        'user_id',
        'note',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'qty' => 'decimal:2',
            'unit_cost_cents' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Part, $this> */
    public function part(): BelongsTo
    {
        return $this->belongsTo(Part::class);
    }

    /** @return BelongsTo<StockLocation, $this> */
    public function location(): BelongsTo
    {
        return $this->belongsTo(StockLocation::class, 'location_id');
    }

    /** @return BelongsTo<WorkOrderItem, $this> */
    public function workOrderItem(): BelongsTo
    {
        return $this->belongsTo(WorkOrderItem::class);
    }
}
