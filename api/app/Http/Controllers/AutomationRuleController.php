<?php

namespace App\Http\Controllers;

use App\Domain\Automation\Actions\ActivateAutomationRule;
use App\Domain\Automation\Actions\ResetAutomationRecipe;
use App\Domain\Automation\Actions\SaveAutomationRule;
use App\Domain\Automation\Actions\SendAutomationRuleTest;
use App\Domain\Automation\Actions\ToggleAutomationRecipe;
use App\Domain\Automation\Rules\AutomationRuleDryRun;
use App\Domain\Automation\Schedules\ServiceType;
use App\Domain\Automation\Stats\AutomationRuleStats;
use App\Models\AutomationRule;
use App\Models\MessageTemplate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AutomationRuleController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('automation.view');

        $rules = AutomationRule::query()
            ->orderByDesc('updated_at')
            ->get();

        return response()->json([
            'data' => $rules->map(fn (AutomationRule $rule): array => $this->rulePayload($rule))->values(),
        ]);
    }

    public function show(AutomationRule $automationRule): JsonResponse
    {
        $this->authorize('automation.view');

        return response()->json([
            'data' => $this->rulePayload($automationRule),
        ]);
    }

    public function store(Request $request, SaveAutomationRule $saveAutomationRule): JsonResponse
    {
        $this->authorize('automation.manage');

        $rule = $saveAutomationRule->create($request->all(), $request->user());

        return response()->json([
            'data' => $this->rulePayload($rule),
        ], 201);
    }

    public function update(
        Request $request,
        AutomationRule $automationRule,
        SaveAutomationRule $saveAutomationRule,
    ): JsonResponse {
        $this->authorize('automation.manage');

        $rule = $saveAutomationRule->update($automationRule, $request->all(), $request->user());

        return response()->json([
            'data' => $this->rulePayload($rule),
        ]);
    }

    public function dryRun(Request $request, AutomationRuleDryRun $dryRun): JsonResponse
    {
        $this->authorize('automation.view');

        $validated = $request->validate([
            'rule_id' => ['nullable', 'uuid', 'exists:automation_rules,id'],
            'name' => ['nullable', 'string'],
            'trigger' => ['nullable', 'array'],
            'conditions' => ['nullable', 'array'],
            'steps' => ['nullable', 'array'],
            'goal' => ['nullable', 'array'],
            'channel_policy' => ['nullable', 'array'],
            'attribution_days' => ['nullable', 'integer'],
            'horizon_days' => ['nullable', 'integer', 'min:7', 'max:90'],
        ]);

        $company = $request->user()?->company;
        abort_if($company === null, 403);

        $horizonDays = (int) ($validated['horizon_days'] ?? 30);

        if (! empty($validated['rule_id'])) {
            $rule = AutomationRule::query()->findOrFail($validated['rule_id']);
            $definition = $dryRun->definitionFromRule($rule);
        } else {
            $definition = [
                'name' => $validated['name'] ?? 'Vorschau',
                'trigger' => $validated['trigger'] ?? [],
                'conditions' => $validated['conditions'] ?? [],
                'steps' => $validated['steps'] ?? [],
                'goal' => $validated['goal'] ?? null,
                'channel_policy' => $validated['channel_policy'] ?? null,
                'attribution_days' => $validated['attribution_days'] ?? 30,
            ];
        }

        return response()->json([
            'data' => $dryRun->preview($company, $definition, $horizonDays),
        ]);
    }

    public function activate(
        Request $request,
        AutomationRule $automationRule,
        ActivateAutomationRule $activateAutomationRule,
    ): JsonResponse {
        $this->authorize('automation.manage');

        $validated = $request->validate([
            'preview_acknowledged' => ['required', 'boolean', 'accepted'],
        ]);

        $rule = $activateAutomationRule->execute(
            $automationRule,
            (bool) $validated['preview_acknowledged'],
        );

        return response()->json([
            'data' => $this->rulePayload($rule),
        ]);
    }

    public function deactivate(AutomationRule $automationRule, ToggleAutomationRecipe $toggle): JsonResponse
    {
        $this->authorize('automation.manage');

        $rule = $toggle->execute($automationRule, false);

        return response()->json([
            'data' => $this->rulePayload($rule),
        ]);
    }

    public function testSend(
        Request $request,
        AutomationRule $automationRule,
        SendAutomationRuleTest $sendAutomationRuleTest,
    ): JsonResponse {
        $this->authorize('automation.manage');

        $validated = $request->validate([
            'step_index' => ['nullable', 'integer', 'min:0'],
            'trigger' => ['nullable', 'array'],
            'conditions' => ['nullable', 'array'],
            'steps' => ['nullable', 'array'],
            'goal' => ['nullable', 'array'],
            'channel_policy' => ['nullable', 'array'],
        ]);

        $definition = isset($validated['steps'])
            ? [
                'steps' => $validated['steps'],
            ]
            : null;

        $sendAutomationRuleTest->execute(
            $automationRule,
            $request->user(),
            $definition,
            (int) ($validated['step_index'] ?? 0),
        );

        return response()->json([
            'data' => [
                'sent_to' => $request->user()?->email,
            ],
        ]);
    }

    public function reset(
        AutomationRule $automationRule,
        ResetAutomationRecipe $resetAutomationRecipe,
    ): JsonResponse {
        $this->authorize('automation.manage');

        abort_if($automationRule->recipe_key === null, 422, 'Nur Rezepte können zurückgesetzt werden.');

        $rule = $resetAutomationRecipe->execute($automationRule);

        return response()->json([
            'data' => $this->rulePayload($rule),
        ]);
    }

    public function catalog(): JsonResponse
    {
        $this->authorize('automation.view');

        return response()->json([
            'data' => [
                'trigger_types' => [
                    ['value' => 'schedule.service_due', 'label' => 'Service fällig'],
                    ['value' => 'schedule.hu_due', 'label' => 'HU fällig'],
                    ['value' => 'service.recorded', 'label' => 'Service erfasst'],
                    ['value' => 'invoice.overdue', 'label' => 'Rechnung überfällig'],
                    ['value' => 'invoice.first_finalized', 'label' => 'Erste Rechnung'],
                ],
                'step_actions' => [
                    ['value' => 'message.send', 'label' => 'Nachricht senden'],
                    ['value' => 'task.create', 'label' => 'Aufgabe erstellen'],
                ],
                'condition_fields' => [
                    ['value' => 'vehicle.status', 'label' => 'Fahrzeugstatus'],
                    ['value' => 'customer.reachable_via', 'label' => 'Kunde erreichbar über'],
                ],
                'service_types' => collect(ServiceType::cases())
                    ->map(fn ($type): array => ['value' => $type->value, 'label' => $type->label()])
                    ->values()
                    ->all(),
            ],
        ]);
    }

    /** @return array<string, mixed> */
    private function rulePayload(AutomationRule $rule): array
    {
        $templateKeys = collect($rule->steps ?? [])
            ->map(fn (array $step): ?string => is_array($step['params'] ?? null) ? ($step['params']['template'] ?? null) : null)
            ->filter(fn (?string $key): bool => is_string($key) && $key !== '')
            ->unique()
            ->values()
            ->all();

        $templates = MessageTemplate::query()
            ->whereIn('key', $templateKeys)
            ->get()
            ->groupBy(fn (MessageTemplate $template): string => $template->key.':'.$template->channel);

        return [
            'id' => $rule->id,
            'name' => $rule->name,
            'recipe_key' => $rule->recipe_key,
            'is_recipe' => $rule->recipe_key !== null,
            'is_active' => $rule->is_active,
            'version' => $rule->version,
            'trigger' => $rule->trigger,
            'conditions' => $rule->conditions ?? [],
            'steps' => $rule->steps ?? [],
            'goal' => $rule->goal,
            'channel_policy' => $rule->channel_policy,
            'attribution_days' => $rule->attribution_days,
            'templates' => collect($rule->steps ?? [])
                ->map(function (array $step) use ($templates): ?array {
                    $params = is_array($step['params'] ?? null) ? $step['params'] : [];
                    $key = $params['template'] ?? null;
                    $channel = $params['channel'] ?? 'email';

                    if (! is_string($key) || $key === '') {
                        return null;
                    }

                    $template = $templates->get($key.':'.$channel)?->first();

                    return [
                        'id' => $template?->id,
                        'key' => $key,
                        'channel' => $channel,
                        'subject' => $template?->subject,
                        'body' => $template?->body,
                    ];
                })
                ->filter()
                ->values()
                ->all(),
            'stats' => app(AutomationRuleStats::class)->forRule($rule),
            'updated_at' => $rule->updated_at?->toIso8601String(),
        ];
    }
}
