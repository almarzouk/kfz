<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\HasUuidV7;
use Database\Factories\WorkOrderItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $position
 * @property string $type
 * @property string $title
 * @property string|null $description
 * @property float|string $qty
 * @property string $unit
 * @property int $unit_price_cents
 * @property float|string $vat_rate
 * @property float|string $discount_percent
 * @property int|null $labor_minutes_est
 * @property int|null $labor_minutes_actual
 * @property string $approval_status
 * @property Carbon|null $approved_at
 * @property array<string, mixed>|null $approval_meta
 */
class WorkOrderItem extends Model
{
    /** @use HasFactory<WorkOrderItemFactory> */
    use BelongsToCompany, HasFactory, HasUuidV7;

    public const TYPE_LABOR = 'labor';

    public const TYPE_PART = 'part';

    public const TYPE_FEE = 'fee';

    public const TYPE_TEXT = 'text';

    public const APPROVAL_NOT_REQUIRED = 'not_required';

    public const APPROVAL_PENDING = 'pending';

    public const APPROVAL_APPROVED = 'approved';

    public const APPROVAL_DECLINED = 'declined';

    protected $fillable = [
        'work_order_id',
        'part_id',
        'subscription_redemption_id',
        'position',
        'type',
        'title',
        'description',
        'qty',
        'unit',
        'unit_price_cents',
        'vat_rate',
        'discount_percent',
        'labor_minutes_est',
        'labor_minutes_actual',
        'approval_status',
        'approved_at',
        'approval_meta',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'qty' => 'decimal:2',
            'vat_rate' => 'decimal:2',
            'discount_percent' => 'decimal:2',
            'approved_at' => 'datetime',
            'approval_meta' => 'array',
        ];
    }

    public function isApprovalLocked(): bool
    {
        return in_array($this->approval_status, [self::APPROVAL_APPROVED, self::APPROVAL_DECLINED], true);
    }

    /** @return BelongsTo<WorkOrder, $this> */
    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(WorkOrder::class);
    }

    /** @return BelongsTo<Part, $this> */
    public function part(): BelongsTo
    {
        return $this->belongsTo(Part::class);
    }
}
