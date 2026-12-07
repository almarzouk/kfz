<?php

namespace App\Http\Controllers;

use App\Domain\Automation\Actions\ToggleAutomationRecipe;
use App\Domain\Automation\Stats\AutomationRuleStats;
use App\Models\AutomationRule;
use App\Models\MessageTemplate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AutomationRecipeController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('automation.view');

        $rules = AutomationRule::query()
            ->whereNotNull('recipe_key')
            ->orderBy('name')
            ->get();

        return response()->json([
            'data' => $rules->map(fn (AutomationRule $rule): array => $this->recipePayload($rule))->values(),
        ]);
    }

    public function update(Request $request, AutomationRule $automationRule): JsonResponse
    {
        $this->authorize('automation.manage');

        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
            'preview_acknowledged' => ['required_if:is_active,true', 'boolean'],
        ]);

        if ($validated['is_active'] && ! ($validated['preview_acknowledged'] ?? false)) {
            return response()->json([
                'type' => 'https://werkstattos.dev/problems/preview-required',
                'title' => 'Vorschau erforderlich',
                'status' => 422,
                'detail' => 'Bitte bestätigen Sie die Dry-Run-Vorschau vor der Aktivierung.',
                'errors' => [
                    'preview_acknowledged' => ['Vorschau muss vor der Aktivierung bestätigt werden.'],
                ],
            ], 422, ['Content-Type' => 'application/problem+json']);
        }

        $rule = app(ToggleAutomationRecipe::class)->execute(
            $automationRule,
            (bool) $validated['is_active'],
        );

        return response()->json([
            'data' => $this->recipePayload($rule),
        ]);
    }

    /** @return array<string, mixed> */
    private function recipePayload(AutomationRule $rule): array
    {
        $templateKeys = collect($rule->steps ?? [])
            ->map(fn (array $step): ?string => is_array($step['params'] ?? null) ? ($step['params']['template'] ?? null) : null)
            ->filter(fn (?string $key): bool => is_string($key) && $key !== '')
            ->unique()
            ->values()
            ->all();

        $templates = MessageTemplate::query()
            ->whereIn('key', $templateKeys)
            ->where('channel', 'email')
            ->get()
            ->keyBy('key');

        return [
            'id' => $rule->id,
            'recipe_key' => $rule->recipe_key,
            'name' => $rule->name,
            'is_active' => $rule->is_active,
            'trigger' => $rule->trigger,
            'steps' => $rule->steps,
            'goal' => $rule->goal,
            'templates' => collect($templateKeys)
                ->map(function (string $key) use ($templates): array {
                    $template = $templates->get($key);

                    return [
                        'id' => $template?->id,
                        'key' => $key,
                        'channel' => 'email',
                        'subject' => $template?->subject,
                        'body' => $template?->body,
                    ];
                })
                ->values()
                ->all(),
            'stats' => app(AutomationRuleStats::class)->forRule($rule),
        ];
    }
}
