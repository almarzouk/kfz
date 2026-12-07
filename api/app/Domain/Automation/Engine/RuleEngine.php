<?php

namespace App\Domain\Automation\Engine;

use App\Domain\Automation\Support\AutomationSubjectContext;
use App\Domain\Automation\Support\GoalEvaluator;
use App\Domain\Billing\States\BillingDocumentType;
use App\Models\Appointment;
use App\Models\AutomationExecution;
use App\Models\AutomationOccurrence;
use App\Models\AutomationRule;
use App\Models\BillingDocument;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Part;
use App\Models\ServiceRecord;

final class RuleEngine
{
    public function __construct(private readonly OccurrenceMaterializer $occurrenceMaterializer) {}

    public function handleServiceRecorded(ServiceRecord $record): void
    {
        $record->loadMissing(['vehicle.customer', 'customer']);
        $vehicle = $record->vehicle;
        $customer = $record->customer ?? $vehicle?->customer;

        if ($vehicle === null || $customer === null) {
            return;
        }

        $context = new AutomationSubjectContext(
            subjectType: 'service_record',
            subjectId: $record->id,
            customer: $customer,
            vehicle: $vehicle,
            serviceRecord: $record,
        );

        $rules = AutomationRule::query()
            ->where('is_active', true)
            ->whereRaw("trigger->>'type' = ?", ['service.recorded'])
            ->get();

        foreach ($rules as $rule) {
            $filterType = $rule->trigger['service_type'] ?? null;

            if ($filterType !== null && $filterType !== $record->service_type) {
                continue;
            }

            $occurrenceKey = $record->service_type.':'.$record->id;
            $this->occurrenceMaterializer->materialize(
                $rule,
                $context,
                $record->performed_at,
                $occurrenceKey,
                Company::query()->find($record->company_id),
            );
        }
    }

    public function handleAppointmentBooked(Appointment $appointment): void
    {
        if ($appointment->automation_occurrence_id !== null) {
            $occurrence = AutomationOccurrence::query()
                ->with('rule')
                ->find($appointment->automation_occurrence_id);

            if ($occurrence !== null && $occurrence->status === AutomationOccurrence::STATUS_ACTIVE) {
                $this->convertOccurrence($occurrence, $appointment);

                return;
            }
        }

        if ($appointment->vehicle_id === null) {
            return;
        }

        $occurrences = AutomationOccurrence::query()
            ->with('rule')
            ->where('status', AutomationOccurrence::STATUS_ACTIVE)
            ->where('subject_type', 'vehicle')
            ->where('subject_id', $appointment->vehicle_id)
            ->get();

        $goalEvaluator = app(GoalEvaluator::class);

        foreach ($occurrences as $occurrence) {
            if (! $goalEvaluator->matchesAppointment($occurrence, $appointment)) {
                continue;
            }

            $this->convertOccurrence($occurrence, $appointment);

            if ($appointment->automation_occurrence_id === null) {
                $appointment->update(['automation_occurrence_id' => $occurrence->id]);
            }
        }
    }

    private function convertOccurrence(AutomationOccurrence $occurrence, Appointment $appointment): void
    {
        AutomationExecution::query()
            ->where('occurrence_id', $occurrence->id)
            ->where('status', AutomationExecution::STATUS_PLANNED)
            ->update([
                'status' => AutomationExecution::STATUS_CANCELLED,
                'status_reason' => 'goal_met',
            ]);

        $occurrence->update([
            'status' => AutomationOccurrence::STATUS_CONVERTED,
            'converted_appointment_id' => $appointment->id,
        ]);
    }

    public function handleInvoiceOverdue(BillingDocument $document): void
    {
        $document->loadMissing(['customer', 'vehicle']);

        if ($document->customer === null) {
            return;
        }

        $context = new AutomationSubjectContext(
            subjectType: 'billing_document',
            subjectId: $document->id,
            customer: $document->customer,
            vehicle: $document->vehicle,
        );

        $rules = AutomationRule::query()
            ->where('is_active', true)
            ->whereRaw("trigger->>'type' = ?", ['invoice.overdue'])
            ->get();

        $anchor = $document->due_date ?? now();

        foreach ($rules as $rule) {
            $occurrenceKey = 'invoice:'.$document->id;
            $this->occurrenceMaterializer->materialize(
                $rule,
                $context,
                $anchor,
                $occurrenceKey,
                Company::query()->find($document->company_id),
            );
        }
    }

    public function handleInvoiceFinalized(BillingDocument $document): void
    {
        if ($document->type !== BillingDocumentType::Invoice) {
            return;
        }

        $document->loadMissing(['customer', 'vehicle']);

        if ($document->customer === null) {
            return;
        }

        $priorInvoices = BillingDocument::query()
            ->where('customer_id', $document->customer_id)
            ->where('type', BillingDocumentType::Invoice)
            ->where('id', '!=', $document->id)
            ->whereNotNull('finalized_at')
            ->exists();

        if ($priorInvoices) {
            return;
        }

        $context = new AutomationSubjectContext(
            subjectType: 'billing_document',
            subjectId: $document->id,
            customer: $document->customer,
            vehicle: $document->vehicle,
        );

        $rules = AutomationRule::query()
            ->where('is_active', true)
            ->whereRaw("trigger->>'type' = ?", ['invoice.first_finalized'])
            ->get();

        foreach ($rules as $rule) {
            $occurrenceKey = 'welcome:'.$document->customer_id;
            $this->occurrenceMaterializer->materialize(
                $rule,
                $context,
                $document->finalized_at ?? now(),
                $occurrenceKey,
                Company::query()->find($document->company_id),
            );
        }
    }

    public function handleStockBelowMinimum(Part $part): void
    {
        $context = new AutomationSubjectContext(
            subjectType: 'part',
            subjectId: $part->id,
        );

        $company = Company::query()->find($part->company_id);

        $rules = AutomationRule::query()
            ->where('is_active', true)
            ->whereRaw("trigger->>'type' = ?", ['inventory.below_minimum'])
            ->get();

        foreach ($rules as $rule) {
            $occurrenceKey = 'below_min:'.$part->id.':'.now()->timestamp;
            $result = $this->occurrenceMaterializer->materialize(
                $rule,
                $context,
                now(),
                $occurrenceKey,
                $company,
            );

            if ($result !== null && $result['created']) {
                app(ExecutionDispatcher::class)->dispatchDue($company, now());
            }
        }
    }

    public function handleInvoicePaid(BillingDocument $document): void
    {
        $document->loadMissing(['customer', 'vehicle']);

        if ($document->customer === null) {
            return;
        }

        $context = new AutomationSubjectContext(
            subjectType: 'billing_document',
            subjectId: $document->id,
            customer: $document->customer,
            vehicle: $document->vehicle,
        );

        $rules = AutomationRule::query()
            ->where('is_active', true)
            ->whereRaw("trigger->>'type' = ?", ['invoice.paid'])
            ->get();

        foreach ($rules as $rule) {
            if (! $this->passesConditions($rule, $document->customer)) {
                continue;
            }

            $occurrenceKey = 'paid:'.$document->id;
            $this->occurrenceMaterializer->materialize(
                $rule,
                $context,
                $document->finalized_at ?? now(),
                $occurrenceKey,
                Company::query()->find($document->company_id),
            );
        }
    }

    public function handleAppointmentMissed(Appointment $appointment): void
    {
        $appointment->loadMissing(['customer', 'vehicle']);

        if ($appointment->customer === null) {
            return;
        }

        $context = new AutomationSubjectContext(
            subjectType: 'appointment',
            subjectId: $appointment->id,
            customer: $appointment->customer,
            vehicle: $appointment->vehicle,
        );

        $rules = AutomationRule::query()
            ->where('is_active', true)
            ->whereRaw("trigger->>'type' = ?", ['appointment.no_show'])
            ->get();

        foreach ($rules as $rule) {
            $occurrenceKey = 'no_show:'.$appointment->id;
            $this->occurrenceMaterializer->materialize(
                $rule,
                $context,
                $appointment->starts_at ?? now(),
                $occurrenceKey,
                Company::query()->find($appointment->company_id),
            );
        }
    }

    private function passesConditions(AutomationRule $rule, Customer $customer): bool
    {
        foreach ($rule->conditions ?? [] as $condition) {
            $field = (string) ($condition['field'] ?? '');
            $op = (string) ($condition['op'] ?? 'eq');
            $value = $condition['value'] ?? null;

            if ($field === 'customer.tags' && $op === 'contains') {
                $tags = $customer->tags ?? [];
                if (is_string($value) && in_array($value, $tags, true)) {
                    return false;
                }
            }
        }

        return true;
    }
}
