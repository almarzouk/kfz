<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\HasUuidV7;
use Database\Factories\BillingDocumentItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $position
 * @property string $type
 * @property string $title
 * @property float|string $qty
 * @property int $unit_price_cents
 * @property float|string $vat_rate
 */
class BillingDocumentItem extends Model
{
    /** @use HasFactory<BillingDocumentItemFactory> */
    use BelongsToCompany, HasFactory, HasUuidV7;

    public const UPDATED_AT = null;

    protected $fillable = [
        'document_id',
        'position',
        'type',
        'title',
        'description',
        'qty',
        'unit',
        'unit_price_cents',
        'vat_rate',
        'discount_percent',
        'source_item_id',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'qty' => 'decimal:2',
            'vat_rate' => 'decimal:2',
            'discount_percent' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<BillingDocument, $this> */
    public function document(): BelongsTo
    {
        return $this->belongsTo(BillingDocument::class, 'document_id');
    }

    /** @return BelongsTo<WorkOrderItem, $this> */
    public function sourceItem(): BelongsTo
    {
        return $this->belongsTo(WorkOrderItem::class, 'source_item_id');
    }
}
