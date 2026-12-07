<?php

namespace App\Domain\Automation\Support;

use App\Models\Appointment;
use App\Models\AutomationOccurrence;
use App\Models\AutomationRule;
use Illuminate\Support\Carbon;

final class GoalEvaluator
{
    public function matchesAppointment(AutomationOccurrence $occurrence, Appointment $appointment): bool
    {
        if ($occurrence->status !== AutomationOccurrence::STATUS_ACTIVE) {
            return false;
        }

        $rule = $occurrence->rule;

        if ($rule === null || ! is_array($rule->goal)) {
            return false;
        }

        $goal = $rule->goal;

        if (($goal['type'] ?? null) !== 'appointment.booked') {
            return false;
        }

        if ($appointment->vehicle_id !== null && $occurrence->subject_type === 'vehicle') {
            if ($occurrence->subject_id !== $appointment->vehicle_id) {
                return false;
            }
        } elseif ($occurrence->subject_type === 'customer') {
            if ($occurrence->subject_id !== $appointment->customer_id) {
                return false;
            }
        } else {
            return false;
        }

        $serviceTypes = $goal['service_types'] ?? [];

        if (is_array($serviceTypes) && $serviceTypes !== [] && $appointment->service_type !== null) {
            if (! in_array($appointment->service_type, $serviceTypes, true)) {
                return false;
            }
        }

        return $this->withinWindow($occurrence, $appointment->starts_at, $rule);
    }

    private function withinWindow(
        AutomationOccurrence $occurrence,
        Carbon $appointmentAt,
        AutomationRule $rule,
    ): bool {
        $window = is_array($rule->goal) ? ($rule->goal['window'] ?? 'occurrence') : 'occurrence';

        if ($window !== 'occurrence') {
            return true;
        }

        $start = $occurrence->anchor_date->copy()->subDays(60);
        $end = $occurrence->anchor_date->copy()->addDays($rule->attribution_days);

        return $appointmentAt->betweenIncluded($start, $end);
    }
}
