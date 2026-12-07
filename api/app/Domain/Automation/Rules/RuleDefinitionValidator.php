<?php

namespace App\Domain\Automation\Rules;

use App\Domain\Automation\Schedules\ServiceType;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class RuleDefinitionValidator
{
    /** @var list<string> */
    private const TRIGGER_TYPES = [
        'schedule.service_due',
        'schedule.hu_due',
        'service.recorded',
        'invoice.overdue',
        'invoice.first_finalized',
        'invoice.paid',
        'appointment.no_show',
        'inventory.below_minimum',
    ];

    /** @var list<string> */
    private const CONDITION_FIELDS = [
        'vehicle.status',
        'customer.reachable_via',
        'customer.tags',
    ];

    /** @var list<string> */
    private const CONDITION_OPS = ['eq', 'neq', 'any', 'contains'];

    /** @var list<string> */
    private const STEP_ACTIONS = ['message.send', 'task.create', 'notification.internal'];

    /** @var list<string> */
    private const GOAL_TYPES = ['appointment.booked'];

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function validate(array $payload): array
    {
        $validated = Validator::make($payload, [
            'name' => ['required', 'string', 'max:120'],
            'trigger' => ['required', 'array'],
            'trigger.type' => ['required', 'string', Rule::in(self::TRIGGER_TYPES)],
            'trigger.service_type' => ['nullable', 'string', Rule::in(ServiceType::values())],
            'trigger.offsets_days' => ['nullable', 'array'],
            'trigger.offsets_days.*' => ['integer'],
            'conditions' => ['nullable', 'array'],
            'conditions.*.field' => ['required', 'string', Rule::in(self::CONDITION_FIELDS)],
            'conditions.*.op' => ['required', 'string', Rule::in(self::CONDITION_OPS)],
            'conditions.*.value' => ['present'],
            'steps' => ['required', 'array', 'min:1'],
            'steps.*.offset_days' => ['required', 'integer'],
            'steps.*.action' => ['required', 'string', Rule::in(self::STEP_ACTIONS)],
            'steps.*.params' => ['required', 'array'],
            'goal' => ['nullable', 'array'],
            'goal.type' => ['nullable', 'string', Rule::in(self::GOAL_TYPES)],
            'goal.service_types' => ['nullable', 'array'],
            'goal.service_types.*' => ['string', Rule::in(ServiceType::values())],
            'goal.window' => ['nullable', 'string', Rule::in(['occurrence'])],
            'goal.cancels_pending' => ['nullable', 'boolean'],
            'channel_policy' => ['nullable', 'array'],
            'channel_policy.quiet_hours' => ['nullable', 'array'],
            'channel_policy.quiet_hours.enabled' => ['nullable', 'boolean'],
            'channel_policy.quiet_hours.start' => ['nullable', 'string', 'max:5'],
            'channel_policy.quiet_hours.end' => ['nullable', 'string', 'max:5'],
            'channel_policy.max_msgs_per_customer_per_week' => ['nullable', 'integer', 'min:1', 'max:20'],
            'attribution_days' => ['nullable', 'integer', 'min:1', 'max:365'],
        ])->validate();

        $this->validateSteps($validated['steps'] ?? []);

        return [
            'name' => $validated['name'],
            'trigger' => $validated['trigger'],
            'conditions' => array_values($validated['conditions'] ?? []),
            'steps' => array_values($validated['steps']),
            'goal' => $validated['goal'] ?? null,
            'channel_policy' => $validated['channel_policy'] ?? null,
            'attribution_days' => (int) ($validated['attribution_days'] ?? 30),
        ];
    }

    /** @param list<array<string, mixed>> $steps */
    private function validateSteps(array $steps): void
    {
        foreach ($steps as $index => $step) {
            $action = (string) ($step['action'] ?? '');
            $params = is_array($step['params'] ?? null) ? $step['params'] : [];

            if ($action === 'message.send') {
                Validator::make($params, [
                    'channel' => ['required', 'string', Rule::in(['email', 'sms'])],
                    'template' => ['required', 'string', 'max:120'],
                    'fallback_channel' => ['nullable', 'string', Rule::in(['email', 'sms'])],
                ])->validate();
            }

            if ($action === 'task.create') {
                Validator::make($params, [
                    'title' => ['required', 'string', 'max:255'],
                    'assign_role' => ['nullable', 'string', 'max:40'],
                ])->validate();
            }

            if ($action === 'notification.internal') {
                Validator::make($params, [
                    'title' => ['required', 'string', 'max:255'],
                    'body' => ['nullable', 'string', 'max:2000'],
                ])->validate();
            }

            if (! in_array($action, self::STEP_ACTIONS, true)) {
                throw ValidationException::withMessages([
                    "steps.{$index}.action" => ['Unsupported action.'],
                ]);
            }
        }
    }
}
