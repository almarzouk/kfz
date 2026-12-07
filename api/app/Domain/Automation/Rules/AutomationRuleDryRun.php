<?php

namespace App\Domain\Automation\Rules;

use App\Domain\Automation\Support\AutomationSubjectContext;
use App\Domain\Automation\Support\ConditionEvaluator;
use App\Domain\Crm\Support\CustomerDisplayName;
use App\Domain\Messaging\TemplateContextFactory;
use App\Domain\Messaging\TemplateRenderer;
use App\Models\AutomationRule;
use App\Models\Company;
use App\Models\MessageTemplate;
use App\Models\ServiceSchedule;
use App\Models\Vehicle;
use Illuminate\Support\Carbon;

final class AutomationRuleDryRun
{
    public function __construct(
        private readonly ConditionEvaluator $conditionEvaluator,
        private readonly TemplateRenderer $templateRenderer,
        private readonly TemplateContextFactory $templateContextFactory,
    ) {}

    /**
     * @param  array<string, mixed>  $definition
     * @return array{
     *     affected_count: int,
     *     horizon_days: int,
     *     samples: list<array<string, mixed>>,
     *     sample_message: array<string, mixed>|null
     * }
     */
    public function preview(Company $company, array $definition, int $horizonDays = 30): array
    {
        $asOf = now();
        $samples = [];
        $triggerType = (string) ($definition['trigger']['type'] ?? '');

        if ($triggerType === 'schedule.service_due') {
            $samples = $this->sampleServiceDue($company, $definition, $asOf, $horizonDays);
        } elseif ($triggerType === 'schedule.hu_due') {
            $samples = $this->sampleHuDue($company, $definition, $asOf, $horizonDays);
        }

        return [
            'affected_count' => count($samples),
            'horizon_days' => $horizonDays,
            'samples' => array_slice($samples, 0, 10),
            'sample_message' => $this->renderSampleMessage($company, $definition, $samples[0] ?? null),
        ];
    }

    /**
     * @param  array<string, mixed>  $definition
     * @return list<array<string, mixed>>
     */
    private function sampleServiceDue(
        Company $company,
        array $definition,
        Carbon $asOf,
        int $horizonDays,
    ): array {
        $serviceType = (string) ($definition['trigger']['service_type'] ?? '');

        if ($serviceType === '') {
            return [];
        }

        $horizonEnd = $asOf->copy()->addDays($horizonDays);
        $samples = [];

        $schedules = ServiceSchedule::query()
            ->where('company_id', $company->id)
            ->where('service_type', $serviceType)
            ->whereNotNull('next_due_at')
            ->whereDate('next_due_at', '>=', $asOf->toDateString())
            ->whereDate('next_due_at', '<=', $horizonEnd->toDateString())
            ->with(['vehicle.customer'])
            ->get();

        foreach ($schedules as $schedule) {
            $vehicle = $schedule->vehicle;
            $customer = $vehicle?->customer;

            if ($vehicle === null || $customer === null) {
                continue;
            }

            $context = new AutomationSubjectContext(
                subjectType: 'vehicle',
                subjectId: $vehicle->id,
                customer: $customer,
                vehicle: $vehicle,
            );

            if (! $this->conditionEvaluator->passes($definition['conditions'] ?? [], $context)) {
                continue;
            }

            $samples[] = [
                'subject_type' => 'vehicle',
                'subject_id' => $vehicle->id,
                'customer_name' => CustomerDisplayName::for($customer),
                'vehicle_plate' => $vehicle->plate,
                'due_date' => $schedule->next_due_at?->format('d.m.Y') ?? '',
                'anchor_date' => $schedule->next_due_at?->toDateString(),
            ];
        }

        return $samples;
    }

    /**
     * @param  array<string, mixed>  $definition
     * @return list<array<string, mixed>>
     */
    private function sampleHuDue(
        Company $company,
        array $definition,
        Carbon $asOf,
        int $horizonDays,
    ): array {
        $horizonEnd = $asOf->copy()->addDays($horizonDays);
        $samples = [];

        $vehicles = Vehicle::query()
            ->where('company_id', $company->id)
            ->where('status', 'active')
            ->whereNotNull('next_hu_at')
            ->whereDate('next_hu_at', '>=', $asOf->toDateString())
            ->whereDate('next_hu_at', '<=', $horizonEnd->toDateString())
            ->with('customer')
            ->get();

        foreach ($vehicles as $vehicle) {
            $customer = $vehicle->customer;

            if ($customer === null) {
                continue;
            }

            $context = new AutomationSubjectContext(
                subjectType: 'vehicle',
                subjectId: $vehicle->id,
                customer: $customer,
                vehicle: $vehicle,
            );

            if (! $this->conditionEvaluator->passes($definition['conditions'] ?? [], $context)) {
                continue;
            }

            $samples[] = [
                'subject_type' => 'vehicle',
                'subject_id' => $vehicle->id,
                'customer_name' => CustomerDisplayName::for($customer),
                'vehicle_plate' => $vehicle->plate,
                'due_date' => $vehicle->next_hu_at?->format('d.m.Y') ?? '',
                'anchor_date' => $vehicle->next_hu_at?->toDateString(),
            ];
        }

        return $samples;
    }

    /**
     * @param  array<string, mixed>  $definition
     * @param  array<string, mixed>|null  $sample
     * @return array<string, mixed>|null
     */
    private function renderSampleMessage(Company $company, array $definition, ?array $sample): ?array
    {
        $steps = $definition['steps'] ?? [];

        foreach ($steps as $index => $step) {
            if (($step['action'] ?? '') !== 'message.send') {
                continue;
            }

            $params = is_array($step['params'] ?? null) ? $step['params'] : [];
            $channel = (string) ($params['channel'] ?? 'email');
            $templateKey = (string) ($params['template'] ?? '');

            if ($templateKey === '') {
                continue;
            }

            $template = MessageTemplate::query()
                ->where('key', $templateKey)
                ->where('channel', $channel)
                ->first();

            if ($template === null) {
                return [
                    'step_index' => $index,
                    'channel' => $channel,
                    'template' => $templateKey,
                    'subject' => null,
                    'body' => '(Vorlage nicht gefunden)',
                ];
            }

            $context = $this->templateContextFactory->build(
                company: $company,
                dueDate: (string) ($sample['due_date'] ?? ''),
            );

            if ($sample !== null) {
                $context['customer.name'] = (string) ($sample['customer_name'] ?? '');
                $context['vehicle.plate'] = (string) ($sample['vehicle_plate'] ?? '');
            }

            $rendered = $this->templateRenderer->render($template->subject, $template->body, $context);

            return [
                'step_index' => $index,
                'channel' => $channel,
                'template' => $templateKey,
                'subject' => $rendered['subject'],
                'body' => $rendered['body'],
            ];
        }

        return null;
    }

    /** @return array<string, mixed> */
    public function definitionFromRule(AutomationRule $rule): array
    {
        return [
            'name' => $rule->name,
            'trigger' => $rule->trigger,
            'conditions' => $rule->conditions ?? [],
            'steps' => $rule->steps ?? [],
            'goal' => $rule->goal,
            'channel_policy' => $rule->channel_policy,
            'attribution_days' => $rule->attribution_days,
        ];
    }
}
