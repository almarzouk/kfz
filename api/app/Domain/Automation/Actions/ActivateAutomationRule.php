<?php

namespace App\Domain\Automation\Actions;

use App\Models\AutomationRule;
use Illuminate\Validation\ValidationException;

final class ActivateAutomationRule
{
    public function execute(AutomationRule $rule, bool $previewAcknowledged): AutomationRule
    {
        if (! $previewAcknowledged) {
            throw ValidationException::withMessages([
                'preview_acknowledged' => ['Vorschau muss vor der Aktivierung bestätigt werden.'],
            ]);
        }

        if ($rule->is_active) {
            return $rule;
        }

        $rule->update(['is_active' => true]);

        return $rule->fresh() ?? $rule;
    }
}
