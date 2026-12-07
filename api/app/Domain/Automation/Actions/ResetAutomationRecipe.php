<?php

namespace App\Domain\Automation\Actions;

use App\Domain\Automation\Seeders\StarterRecipes;
use App\Models\AutomationRule;
use App\Models\MessageTemplate;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ResetAutomationRecipe
{
    public function execute(AutomationRule $rule): AutomationRule
    {
        if ($rule->recipe_key === null) {
            throw ValidationException::withMessages([
                'recipe_key' => ['Nur Rezepte können auf Standard zurückgesetzt werden.'],
            ]);
        }

        $definition = collect(StarterRecipes::definitions())
            ->firstWhere('recipe_key', $rule->recipe_key);

        if ($definition === null) {
            throw ValidationException::withMessages([
                'recipe_key' => ['Rezept-Definition nicht gefunden.'],
            ]);
        }

        return DB::transaction(function () use ($rule, $definition): AutomationRule {
            $nextVersion = $rule->is_active ? $rule->version + 1 : $rule->version;

            $rule->update([
                'name' => (string) $definition['name'],
                'version' => $nextVersion,
                'trigger' => $definition['trigger'],
                'conditions' => $definition['conditions'] ?? [],
                'steps' => $definition['steps'],
                'goal' => $definition['goal'] ?? null,
                'channel_policy' => $definition['channel_policy'] ?? null,
                'attribution_days' => (int) ($definition['attribution_days'] ?? 30),
            ]);

            foreach ($definition['templates'] ?? [] as $template) {
                if (! is_array($template)) {
                    continue;
                }

                $key = (string) ($template['key'] ?? '');
                $channel = (string) ($template['channel'] ?? 'email');

                if ($key === '') {
                    continue;
                }

                MessageTemplate::query()->updateOrCreate(
                    [
                        'company_id' => $rule->company_id,
                        'key' => $key,
                        'channel' => $channel,
                    ],
                    [
                        'subject' => $template['subject'] ?? null,
                        'body' => (string) ($template['body'] ?? ''),
                        'is_recipe_default' => true,
                    ],
                );
            }

            return $rule->fresh() ?? $rule;
        });
    }
}
