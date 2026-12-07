<?php

namespace App\Domain\Automation\Ledger;

use App\Domain\Crm\Support\CustomerDisplayName;
use App\Models\AutomationExecution;
use App\Models\AutomationOccurrence;
use App\Models\BillingDocument;
use App\Models\Communication;
use App\Models\Customer;
use App\Models\ServiceRecord;
use App\Models\Vehicle;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

final class AutomationLedgerQuery
{
    /**
     * @param  array{
     *     rule_id?: string|null,
     *     status?: string|null,
     *     customer_id?: string|null,
     *     per_page?: int
     * }  $filters
     * @return LengthAwarePaginator<int, AutomationExecution>
     */
    public function paginate(array $filters): LengthAwarePaginator
    {
        $query = AutomationExecution::query()
            ->with(['occurrence.rule'])
            ->orderByDesc('planned_at')
            ->orderByDesc('id');

        if (! empty($filters['rule_id'])) {
            $query->whereHas('occurrence', fn (Builder $builder): Builder => $builder->where('rule_id', $filters['rule_id']));
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['customer_id'])) {
            $customerId = (string) $filters['customer_id'];
            $vehicleIds = Vehicle::query()->where('customer_id', $customerId)->pluck('id');

            $query->whereHas('occurrence', function (Builder $builder) use ($customerId, $vehicleIds): void {
                $builder->where(function (Builder $inner) use ($customerId, $vehicleIds): void {
                    $inner->where(function (Builder $direct) use ($customerId): void {
                        $direct->where('subject_type', 'customer')->where('subject_id', $customerId);
                    });

                    if ($vehicleIds->isNotEmpty()) {
                        $inner->orWhere(function (Builder $vehicleMatch) use ($vehicleIds): void {
                            $vehicleMatch->where('subject_type', 'vehicle')
                                ->whereIn('subject_id', $vehicleIds);
                        });
                    }
                });
            });
        }

        $perPage = min(100, max(1, (int) ($filters['per_page'] ?? 25)));

        return $query->paginate($perPage)->withQueryString();
    }

    /** @return array<string, mixed> */
    public function serializeExecution(AutomationExecution $execution): array
    {
        $occurrence = $execution->occurrence;
        $rule = $occurrence?->rule;
        $customer = $occurrence !== null ? $this->resolveCustomer($occurrence) : null;
        $vehicle = $occurrence !== null ? $this->resolveVehicle($occurrence) : null;
        $communication = $execution->communication_id !== null
            ? Communication::query()->find($execution->communication_id)
            : null;

        $params = is_array($execution->params) ? $execution->params : [];
        $renderedMessage = null;

        if ($communication !== null) {
            $renderedMessage = [
                'subject' => $communication->subject,
                'body' => $communication->body_preview,
                'channel' => $communication->channel,
            ];
        } elseif ($execution->action === 'task.create') {
            $renderedMessage = [
                'subject' => 'Aufgabe',
                'body' => (string) ($params['title'] ?? ''),
                'channel' => 'task',
            ];
        }

        return [
            'id' => $execution->id,
            'step_index' => $execution->step_index,
            'action' => $execution->action,
            'channel' => $params['channel'] ?? null,
            'template' => $params['template'] ?? null,
            'planned_at' => $execution->planned_at?->toIso8601String(),
            'executed_at' => $execution->executed_at?->toIso8601String(),
            'status' => $execution->status,
            'status_reason' => $execution->status_reason,
            'rule' => $rule !== null ? [
                'id' => $rule->id,
                'name' => $rule->name,
                'recipe_key' => $rule->recipe_key,
            ] : null,
            'occurrence_id' => $occurrence?->id,
            'customer' => $customer !== null ? [
                'id' => $customer->id,
                'name' => CustomerDisplayName::for($customer),
            ] : null,
            'vehicle' => $vehicle !== null ? [
                'id' => $vehicle->id,
                'plate' => $vehicle->plate,
            ] : null,
            'rendered_message' => $renderedMessage,
        ];
    }

    private function resolveCustomer(AutomationOccurrence $occurrence): ?Customer
    {
        return match ($occurrence->subject_type) {
            'customer' => Customer::query()->find($occurrence->subject_id),
            'vehicle' => Vehicle::query()->find($occurrence->subject_id)?->customer,
            'service_record' => ServiceRecord::query()->find($occurrence->subject_id)?->customer,
            'billing_document' => BillingDocument::query()->find($occurrence->subject_id)?->customer,
            default => null,
        };
    }

    private function resolveVehicle(AutomationOccurrence $occurrence): ?Vehicle
    {
        return match ($occurrence->subject_type) {
            'vehicle' => Vehicle::query()->find($occurrence->subject_id),
            'service_record' => ServiceRecord::query()->find($occurrence->subject_id)?->vehicle,
            default => null,
        };
    }
}
