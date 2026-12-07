<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\HasUuidV7;
use Database\Factories\WorkOrderTaskFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property string $title
 * @property string $source
 * @property Carbon|null $done_at
 * @property Carbon|null $due_at
 * @property Carbon|null $created_at
 */
class WorkOrderTask extends Model
{
    /** @use HasFactory<WorkOrderTaskFactory> */
    use BelongsToCompany, HasFactory, HasUuidV7;

    public const SOURCE_MANUAL = 'manual';

    public const SOURCE_AUTOMATION = 'automation';

    public const SOURCE_QC_TEMPLATE = 'qc_template';

    public $timestamps = false;

    protected $fillable = [
        'work_order_id',
        'work_order_item_id',
        'title',
        'assigned_user_id',
        'done_at',
        'done_by',
        'source',
        'due_at',
        'created_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'done_at' => 'datetime',
            'due_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<WorkOrder, $this> */
    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(WorkOrder::class);
    }

    /** @return BelongsTo<WorkOrderItem, $this> */
    public function workOrderItem(): BelongsTo
    {
        return $this->belongsTo(WorkOrderItem::class);
    }

    /** @return BelongsTo<User, $this> */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    /** @return BelongsTo<User, $this> */
    public function doneByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'done_by');
    }

    public function isDone(): bool
    {
        return $this->done_at !== null;
    }
}
