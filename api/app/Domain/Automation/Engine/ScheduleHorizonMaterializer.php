<?php

namespace App\Domain\Automation\Engine;

use App\Domain\Automation\Support\AutomationSubjectContext;
use App\Models\AutomationRule;
use App\Models\Company;
use App\Models\ServiceSchedule;
use App\Models\Vehicle;
use Illuminate\Support\Carbon;

final class ScheduleHorizonMaterializer
{
    public function __construct(private readonly OccurrenceMaterializer $occurrenceMaterializer) {}

    public function execute(?Company $company = null, ?Carbon $asOf = null): int
    {
        $asOf ??= now();
        $materialized = 0;

        $rulesQuery = AutomationRule::query()
            ->withoutGlobalScopes()
            ->where('is_active', true)
            ->whereRaw("trigger->>'type' = ?", ['schedule.service_due']);

        if ($company !== null) {
            $rulesQuery->where('company_id', $company->id);
        }

        foreach ($rulesQuery->get() as $rule) {
            $serviceType = (string) ($rule->trigger['service_type'] ?? '');

            if ($serviceType === '') {
                continue;
            }

            $schedulesQuery = ServiceSchedule::query()
                ->withoutGlobalScopes()
                ->where('company_id', $rule->company_id)
                ->where('service_type', $serviceType)
                ->whereNotNull('next_due_at');

            if ($company !== null) {
                $schedulesQuery->where('company_id', $company->id);
            }

            foreach ($schedulesQuery->get() as $schedule) {
                if ($schedule->next_due_at === null) {
                    continue;
                }

                if ($schedule->next_due_at->greaterThan($asOf->copy()->addDays(90))) {
                    continue;
                }

                $vehicle = $schedule->vehicle()->first();

                if ($vehicle === null) {
                    continue;
                }

                $customer = $vehicle->customer()->first();

                if ($customer === null) {
                    continue;
                }

                $context = new AutomationSubjectContext(
                    subjectType: 'vehicle',
                    subjectId: $vehicle->id,
                    customer: $customer,
                    vehicle: $vehicle,
                );

                $occurrenceKey = $serviceType.':'.$schedule->next_due_at->format('Y-m-d');
                $result = $this->occurrenceMaterializer->materialize(
                    $rule,
                    $context,
                    $schedule->next_due_at,
                    $occurrenceKey,
                    Company::query()->find($rule->company_id),
                );

                if ($result !== null && $result['created']) {
                    $materialized++;
                }
            }
        }

        $huRulesQuery = AutomationRule::query()
            ->withoutGlobalScopes()
            ->where('is_active', true)
            ->whereRaw("trigger->>'type' = ?", ['schedule.hu_due']);

        if ($company !== null) {
            $huRulesQuery->where('company_id', $company->id);
        }

        foreach ($huRulesQuery->get() as $rule) {
            $vehiclesQuery = Vehicle::query()
                ->withoutGlobalScopes()
                ->where('company_id', $rule->company_id)
                ->whereNotNull('next_hu_at')
                ->where('status', 'active');

            if ($company !== null) {
                $vehiclesQuery->where('company_id', $company->id);
            }

            foreach ($vehiclesQuery->get() as $vehicle) {
                if ($vehicle->next_hu_at === null) {
                    continue;
                }

                if ($vehicle->next_hu_at->greaterThan($asOf->copy()->addDays(90))) {
                    continue;
                }

                $customer = $vehicle->customer()->first();

                if ($customer === null) {
                    continue;
                }

                $context = new AutomationSubjectContext(
                    subjectType: 'vehicle',
                    subjectId: $vehicle->id,
                    customer: $customer,
                    vehicle: $vehicle,
                );

                $occurrenceKey = 'hu:'.$vehicle->next_hu_at->format('Y-m-d');
                $result = $this->occurrenceMaterializer->materialize(
                    $rule,
                    $context,
                    $vehicle->next_hu_at,
                    $occurrenceKey,
                    Company::query()->find($rule->company_id),
                );

                if ($result !== null && $result['created']) {
                    $materialized++;
                }
            }
        }

        return $materialized;
    }
}
