<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\HasUuidV7;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string $name
 * @property string|null $recipe_key
 * @property bool $is_active
 * @property int $version
 * @property array<string, mixed> $trigger
 * @property array<int, array<string, mixed>> $conditions
 * @property array<int, array<string, mixed>> $steps
 * @property array<string, mixed>|null $goal
 * @property array<string, mixed>|null $channel_policy
 * @property int $attribution_days
 */
class AutomationRule extends Model
{
    use BelongsToCompany, HasUuidV7;

    protected $fillable = [
        'name',
        'recipe_key',
        'is_active',
        'version',
        'trigger',
        'conditions',
        'steps',
        'goal',
        'channel_policy',
        'attribution_days',
        'created_by',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'trigger' => 'array',
            'conditions' => 'array',
            'steps' => 'array',
            'goal' => 'array',
            'channel_policy' => 'array',
        ];
    }

    /** @return HasMany<AutomationOccurrence, $this> */
    public function occurrences(): HasMany
    {
        return $this->hasMany(AutomationOccurrence::class, 'rule_id');
    }
}
