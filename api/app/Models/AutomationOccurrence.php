<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\HasUuidV7;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property string $subject_type
 * @property string $subject_id
 * @property string $occurrence_key
 * @property Carbon $anchor_date
 * @property string $status
 * @property int $rule_version
 */
class AutomationOccurrence extends Model
{
    use BelongsToCompany, HasUuidV7;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_CONVERTED = 'converted';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'rule_id',
        'rule_version',
        'subject_type',
        'subject_id',
        'occurrence_key',
        'anchor_date',
        'status',
        'converted_appointment_id',
        'attributed_revenue_cents',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'anchor_date' => 'date',
        ];
    }

    /** @return BelongsTo<AutomationRule, $this> */
    public function rule(): BelongsTo
    {
        return $this->belongsTo(AutomationRule::class, 'rule_id');
    }

    /** @return BelongsTo<Appointment, $this> */
    public function convertedAppointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class, 'converted_appointment_id');
    }

    /** @return HasMany<AutomationExecution, $this> */
    public function executions(): HasMany
    {
        return $this->hasMany(AutomationExecution::class, 'occurrence_id')->orderBy('step_index');
    }

    /** @return HasMany<RevenueAttribution, $this> */
    public function revenueAttributions(): HasMany
    {
        return $this->hasMany(RevenueAttribution::class, 'source_id')
            ->where('source_type', RevenueAttribution::SOURCE_AUTOMATION_OCCURRENCE);
    }
}
