<?php

namespace App\Domain\Kiosk;

use App\Models\EmployeeProfile;
use App\Models\KioskStation;
use App\Models\KioskSyncEvent;
use App\Models\WorkOrder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SyncKioskEvents
{
    public function __construct(
        private readonly ResolveKioskEmployee $resolveEmployee,
        private readonly ProcessKioskAction $processAction,
    ) {}

    /**
     * @param  list<array<string, mixed>>  $events
     * @return list<array<string, mixed>>
     */
    public function execute(KioskStation $station, array $events): array
    {
        $results = [];

        foreach ($events as $event) {
            $clientEventId = (string) ($event['client_event_id'] ?? '');

            if ($clientEventId === '') {
                continue;
            }

            $existing = KioskSyncEvent::query()
                ->where('station_id', $station->id)
                ->where('client_event_id', $clientEventId)
                ->first();

            if ($existing !== null) {
                $results[] = [
                    'client_event_id' => $clientEventId,
                    'status' => 'duplicate',
                    'time_entry_id' => $existing->time_entry_id,
                ];

                continue;
            }

            $employee = $this->resolveEventEmployee($event);
            $occurredAt = Carbon::parse((string) $event['occurred_at']);
            $action = (string) ($event['action'] ?? '');

            $workOrder = null;

            if (isset($event['work_order_id'])) {
                $workOrder = WorkOrder::query()->find($event['work_order_id']);
            } elseif (isset($event['work_order_number'])) {
                $workOrder = WorkOrder::query()
                    ->where('number', $event['work_order_number'])
                    ->first();
            }

            $processed = DB::transaction(function () use (
                $station,
                $employee,
                $action,
                $occurredAt,
                $workOrder,
                $clientEventId,
            ): array {
                $result = $this->processAction->execute($employee, $action, $occurredAt, $workOrder);

                $sync = KioskSyncEvent::query()->create([
                    'station_id' => $station->id,
                    'client_event_id' => $clientEventId,
                    'time_entry_id' => $result['entry']?->id,
                ]);

                return [
                    'client_event_id' => $clientEventId,
                    'status' => 'synced',
                    'time_entry_id' => $sync->time_entry_id,
                ];
            });

            $results[] = $processed;
        }

        return $results;
    }

    /** @param array<string, mixed> $event */
    private function resolveEventEmployee(array $event): EmployeeProfile
    {
        if (isset($event['employee_id'])) {
            $employee = EmployeeProfile::query()->find($event['employee_id']);

            if ($employee !== null) {
                return $employee;
            }
        }

        if (isset($event['badge_token'])) {
            return $this->resolveEmployee->byBadge((string) $event['badge_token']);
        }

        throw ValidationException::withMessages([
            'employee' => 'Mitarbeiter konnte nicht aufgelöst werden.',
        ]);
    }
}
