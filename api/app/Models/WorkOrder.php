<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\HasUuidV7;
use Database\Factories\WorkOrderFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property string $number
 * @property string $status
 * @property string $priority
 * @property string $source
 * @property Carbon|null $scheduled_at
 * @property Carbon|null $due_at
 * @property Carbon|null $completed_at
 * @property string|null $customer_wishes
 * @property string|null $internal_notes
 * @property array<string, mixed>|null $totals
 */
class WorkOrder extends Model
{
    /** @use HasFactory<WorkOrderFactory> */
    use BelongsToCompany, HasFactory, HasUuidV7;

    protected $fillable = [
        'number',
        'customer_id',
        'vehicle_id',
        'status',
        'priority',
        'source',
        'scheduled_at',
        'due_at',
        'completed_at',
        'customer_wishes',
        'internal_notes',
        'totals',
        'stock_consumed_at',
        'created_by',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'due_at' => 'datetime',
            'completed_at' => 'datetime',
            'totals' => 'array',
        ];
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** @return BelongsTo<Vehicle, $this> */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return HasMany<WorkOrderStatusEvent, $this> */
    public function statusEvents(): HasMany
    {
        return $this->hasMany(WorkOrderStatusEvent::class)->orderByDesc('created_at');
    }

    /** @return HasMany<WorkOrderAssignee, $this> */
    public function assignees(): HasMany
    {
        return $this->hasMany(WorkOrderAssignee::class);
    }

    /** @return HasMany<WorkOrderItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(WorkOrderItem::class)->orderBy('position');
    }

    /** @return HasMany<WorkOrderTask, $this> */
    public function tasks(): HasMany
    {
        return $this->hasMany(WorkOrderTask::class)->orderBy('created_at');
    }

    /** @return HasMany<WorkOrderMedia, $this> */
    public function media(): HasMany
    {
        return $this->hasMany(WorkOrderMedia::class)->orderByDesc('created_at');
    }

    /** @return HasMany<WorkOrderComment, $this> */
    public function comments(): HasMany
    {
        return $this->hasMany(WorkOrderComment::class)->orderBy('created_at');
    }
}
