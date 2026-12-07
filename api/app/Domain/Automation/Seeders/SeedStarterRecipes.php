<?php

namespace App\Domain\Automation\Seeders;

use App\Models\AutomationRule;
use App\Models\Company;
use App\Models\MessageTemplate;

final class SeedStarterRecipes
{
    public function execute(Company $company): void
    {
        foreach ([...StarterRecipes::definitions(), ...ExtendedRecipes::definitions()] as $definition) {
            $this->seedRecipe($company, $definition);
        }
    }

    /**
     * @param  array<string, mixed>  $definition
     */
    private function seedRecipe(Company $company, array $definition): void
    {
        $recipeKey = (string) $definition['recipe_key'];

        if (AutomationRule::query()->where('recipe_key', $recipeKey)->exists()) {
            return;
        }

        AutomationRule::query()->create([
            'company_id' => $company->id,
            'name' => (string) $definition['name'],
            'recipe_key' => $recipeKey,
            'is_active' => (bool) ($definition['is_active'] ?? true),
            'version' => 1,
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

            MessageTemplate::query()->firstOrCreate(
                [
                    'company_id' => $company->id,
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
    }
}
