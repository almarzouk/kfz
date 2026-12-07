<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\HasUuidV7;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $step_index
 * @property string $action
 * @property array<string, mixed>|null $params
 * @property Carbon $planned_at
 * @property string $status
 * @property string|null $status_reason
 * @property Carbon|null $executed_at
 * @property int $attempts
 */
class AutomationExecution extends Model
{
    use BelongsToCompany, HasUuidV7;

    public const STATUS_PLANNED = 'planned';

    public const STATUS_PROCESSING = 'processing';

    public const STATUS_SENT = 'sent';

    public const STATUS_SKIPPED = 'skipped';

    public const STATUS_FAILED = 'failed';

    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'occurrence_id',
        'step_index',
        'action',
        'params',
        'planned_at',
        'status',
        'status_reason',
        'executed_at',
        'communication_id',
        'attempts',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'params' => 'array',
            'planned_at' => 'datetime',
            'executed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<AutomationOccurrence, $this> */
    public function occurrence(): BelongsTo
    {
        return $this->belongsTo(AutomationOccurrence::class, 'occurrence_id');
    }
}
