<?php

namespace App\Domain\Automation\Engine;

use App\Domain\Automation\Support\AutomationSubjectContext;
use App\Domain\Automation\Support\ConditionEvaluator;
use App\Domain\Automation\Support\QuietHoursGate;
use App\Models\AutomationExecution;
use App\Models\AutomationOccurrence;
use App\Models\AutomationRule;
use App\Models\Company;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

final class OccurrenceMaterializer
{
    public function __construct(
        private readonly ConditionEvaluator $conditionEvaluator,
        private readonly QuietHoursGate $quietHoursGate,
    ) {}

    /**
     * @return array{occurrence: AutomationOccurrence, created: bool}|null
     */
    public function materialize(
        AutomationRule $rule,
        AutomationSubjectContext $context,
        Carbon $anchorDate,
        string $occurrenceKey,
        ?Company $company = null,
    ): ?array {
        if (! $rule->is_active) {
            return null;
        }

        if (! $this->conditionEvaluator->passes($rule->conditions ?? [], $context)) {
            return null;
        }

        return DB::transaction(function () use ($rule, $context, $anchorDate, $occurrenceKey, $company): ?array {
            $existing = AutomationOccurrence::query()
                ->where('rule_id', $rule->id)
                ->where('subject_type', $context->subjectType)
                ->where('subject_id', $context->subjectId)
                ->where('occurrence_key', $occurrenceKey)
                ->first();

            if ($existing !== null) {
                return ['occurrence' => $existing, 'created' => false];
            }

            $occurrence = AutomationOccurrence::query()->create([
                'rule_id' => $rule->id,
                'rule_version' => $rule->version,
                'subject_type' => $context->subjectType,
                'subject_id' => $context->subjectId,
                'occurrence_key' => $occurrenceKey,
                'anchor_date' => $anchorDate->toDateString(),
                'status' => AutomationOccurrence::STATUS_ACTIVE,
            ]);

            foreach (array_values($rule->steps ?? []) as $index => $step) {
                $offsetDays = (int) ($step['offset_days'] ?? 0);
                $plannedAt = $this->planStepAt($anchorDate, $offsetDays, $rule, $company);

                AutomationExecution::query()->create([
                    'occurrence_id' => $occurrence->id,
                    'step_index' => $index,
                    'action' => (string) ($step['action'] ?? 'message.send'),
                    'params' => is_array($step['params'] ?? null) ? $step['params'] : [],
                    'planned_at' => $plannedAt,
                    'status' => AutomationExecution::STATUS_PLANNED,
                ]);
            }

            return [
                'occurrence' => $occurrence->fresh(['executions']),
                'created' => true,
            ];
        });
    }

    private function planStepAt(
        Carbon $anchorDate,
        int $offsetDays,
        AutomationRule $rule,
        ?Company $company,
    ): Carbon {
        $at = $anchorDate->copy()->startOfDay()->addDays($offsetDays)->setTime(10, 0);

        return $this->quietHoursGate->adjustForSend($at, $company, $rule->channel_policy);
    }
}
