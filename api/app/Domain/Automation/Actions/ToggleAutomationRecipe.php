<?php

namespace App\Domain\Automation\Actions;

use App\Models\AutomationExecution;
use App\Models\AutomationOccurrence;
use App\Models\AutomationRule;
use Illuminate\Support\Facades\DB;

final class ToggleAutomationRecipe
{
    public function execute(AutomationRule $rule, bool $isActive): AutomationRule
    {
        return DB::transaction(function () use ($rule, $isActive): AutomationRule {
            if (! $isActive) {
                $occurrenceIds = AutomationOccurrence::query()
                    ->where('rule_id', $rule->id)
                    ->where('status', AutomationOccurrence::STATUS_ACTIVE)
                    ->pluck('id');

                if ($occurrenceIds->isNotEmpty()) {
                    AutomationExecution::query()
                        ->whereIn('occurrence_id', $occurrenceIds)
                        ->where('status', AutomationExecution::STATUS_PLANNED)
                        ->update([
                            'status' => AutomationExecution::STATUS_CANCELLED,
                            'status_reason' => 'rule_deactivated',
                        ]);
                }
            }

            $rule->update(['is_active' => $isActive]);

            return $rule->fresh() ?? $rule;
        });
    }
}
