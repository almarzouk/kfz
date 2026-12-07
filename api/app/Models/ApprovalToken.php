<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\HasUuidV7;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property string $token
 * @property Carbon $expires_at
 * @property Carbon|null $consumed_at
 */
class ApprovalToken extends Model
{
    use BelongsToCompany, HasUuidV7;

    protected $fillable = [
        'work_order_id',
        'token',
        'expires_at',
        'consumed_at',
        'created_by',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'consumed_at' => 'datetime',
        ];
    }

    public function isValid(?Carbon $asOf = null): bool
    {
        $asOf ??= now();

        return $this->consumed_at === null && $this->expires_at->greaterThan($asOf);
    }

    /** @return BelongsTo<WorkOrder, $this> */
    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(WorkOrder::class);
    }
}
