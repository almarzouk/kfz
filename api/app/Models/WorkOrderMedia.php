<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\HasUuidV7;
use Database\Factories\WorkOrderMediaFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property string $kind
 * @property string|null $caption
 * @property string $disk
 * @property string $path
 * @property string $original_filename
 * @property string $mime_type
 * @property int $size_bytes
 * @property bool $share_with_customer
 * @property Carbon|null $created_at
 */
class WorkOrderMedia extends Model
{
    /** @use HasFactory<WorkOrderMediaFactory> */
    use BelongsToCompany, HasFactory, HasUuidV7;

    public const KIND_FINDING = 'finding';

    public const KIND_BEFORE = 'before';

    public const KIND_AFTER = 'after';

    public const KIND_DAMAGE = 'damage';

    public const KIND_VIDEO = 'video';

    public $timestamps = false;

    protected $fillable = [
        'work_order_id',
        'kind',
        'caption',
        'disk',
        'path',
        'original_filename',
        'mime_type',
        'size_bytes',
        'share_with_customer',
        'taken_by',
        'created_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'share_with_customer' => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeShareable(Builder $query): Builder
    {
        return $query->where('share_with_customer', true);
    }

    /** @return BelongsTo<WorkOrder, $this> */
    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(WorkOrder::class);
    }

    /** @return BelongsTo<User, $this> */
    public function takenByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'taken_by');
    }
}
