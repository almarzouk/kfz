<?php

namespace App\Models;

use App\Domain\People\States\TimeEntryKind;
use App\Domain\People\States\TimeEntrySource;
use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\HasUuidV7;
use Database\Factories\TimeEntryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property string $employee_id
 * @property TimeEntryKind $kind
 * @property string|null $work_order_id
 * @property string|null $work_order_item_id
 * @property Carbon $started_at
 * @property Carbon|null $ended_at
 * @property TimeEntrySource $source
 * @property string|null $adjusted_from_id
 * @property string|null $adjusted_by
 * @property string|null $adjustment_note
 */
class TimeEntry extends Model
{
    /** @use HasFactory<TimeEntryFactory> */
    use BelongsToCompany, HasFactory, HasUuidV7;

    public $timestamps = true;

    protected $fillable = [
        'employee_id',
        'kind',
        'work_order_id',
        'work_order_item_id',
        'started_at',
        'ended_at',
        'source',
        'adjusted_from_id',
        'adjusted_by',
        'adjustment_note',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'kind' => TimeEntryKind::class,
            'source' => TimeEntrySource::class,
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
        ];
    }

    public function isRunning(): bool
    {
        return $this->ended_at === null;
    }

    public function durationSeconds(): int
    {
        $end = $this->ended_at ?? now();

        return max(0, (int) $this->started_at->diffInSeconds($end));
    }

    /** @return BelongsTo<EmployeeProfile, $this> */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(EmployeeProfile::class, 'employee_id');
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
    public function adjustedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'adjusted_by');
    }

    /** @return BelongsTo<TimeEntry, $this> */
    public function adjustedFrom(): BelongsTo
    {
        return $this->belongsTo(self::class, 'adjusted_from_id');
    }
}
