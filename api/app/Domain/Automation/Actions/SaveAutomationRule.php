<?php

namespace App\Domain\Automation\Actions;

use App\Domain\Automation\Rules\RuleDefinitionValidator;
use App\Models\AutomationRule;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class SaveAutomationRule
{
    public function __construct(private readonly RuleDefinitionValidator $validator) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public function create(array $payload, User $user): AutomationRule
    {
        $definition = $this->validator->validate($payload);

        return AutomationRule::query()->create([
            'company_id' => $user->company_id,
            'name' => $definition['name'],
            'recipe_key' => null,
            'is_active' => false,
            'version' => 1,
            'trigger' => $definition['trigger'],
            'conditions' => $definition['conditions'],
            'steps' => $definition['steps'],
            'goal' => $definition['goal'],
            'channel_policy' => $definition['channel_policy'],
            'attribution_days' => $definition['attribution_days'],
            'created_by' => $user->id,
        ]);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function update(AutomationRule $rule, array $payload, User $user): AutomationRule
    {
        $definition = $this->validator->validate($payload);

        return DB::transaction(function () use ($rule, $definition, $user): AutomationRule {
            $contentChanged = $this->contentChanged($rule, $definition);
            $nextVersion = $rule->version;

            if ($rule->is_active && $contentChanged) {
                $nextVersion = $rule->version + 1;
            }

            $rule->update([
                'name' => $definition['name'],
                'version' => $nextVersion,
                'trigger' => $definition['trigger'],
                'conditions' => $definition['conditions'],
                'steps' => $definition['steps'],
                'goal' => $definition['goal'],
                'channel_policy' => $definition['channel_policy'],
                'attribution_days' => $definition['attribution_days'],
                'created_by' => $user->id,
            ]);

            return $rule->fresh() ?? $rule;
        });
    }

    /** @param array<string, mixed> $definition */
    private function contentChanged(AutomationRule $rule, array $definition): bool
    {
        $current = [
            'trigger' => $rule->trigger,
            'conditions' => $rule->conditions ?? [],
            'steps' => $rule->steps ?? [],
            'goal' => $rule->goal,
            'channel_policy' => $rule->channel_policy,
            'attribution_days' => $rule->attribution_days,
        ];

        $next = [
            'trigger' => $definition['trigger'],
            'conditions' => $definition['conditions'],
            'steps' => $definition['steps'],
            'goal' => $definition['goal'],
            'channel_policy' => $definition['channel_policy'],
            'attribution_days' => $definition['attribution_days'],
        ];

        return json_encode($current) !== json_encode($next);
    }
}
