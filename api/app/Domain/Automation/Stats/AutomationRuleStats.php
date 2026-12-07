<?php

namespace App\Domain\Automation\Stats;

use App\Models\AutomationExecution;
use App\Models\AutomationOccurrence;
use App\Models\AutomationRule;
use App\Models\RevenueAttribution;

final class AutomationRuleStats
{
    /** @return array<string, int> */
    public function forRule(AutomationRule $rule): array
    {
        $occurrenceIds = AutomationOccurrence::query()
            ->where('rule_id', $rule->id)
            ->pluck('id');

        $executionsQuery = AutomationExecution::query()->whereIn('occurrence_id', $occurrenceIds);

        return [
            'occurrences_total' => $occurrenceIds->count(),
            'executions_sent' => (clone $executionsQuery)
                ->where('status', AutomationExecution::STATUS_SENT)
                ->count(),
            'executions_planned' => (clone $executionsQuery)
                ->where('status', AutomationExecution::STATUS_PLANNED)
                ->count(),
            'executions_skipped' => (clone $executionsQuery)
                ->where('status', AutomationExecution::STATUS_SKIPPED)
                ->count(),
            'executions_cancelled' => (clone $executionsQuery)
                ->where('status', AutomationExecution::STATUS_CANCELLED)
                ->count(),
            'executions_failed' => (clone $executionsQuery)
                ->where('status', AutomationExecution::STATUS_FAILED)
                ->count(),
            'conversions' => AutomationOccurrence::query()
                ->where('rule_id', $rule->id)
                ->where('status', AutomationOccurrence::STATUS_CONVERTED)
                ->count(),
            'attributed_revenue_cents' => (int) RevenueAttribution::query()
                ->where('rule_id', $rule->id)
                ->sum('amount_cents'),
        ];
    }
}
