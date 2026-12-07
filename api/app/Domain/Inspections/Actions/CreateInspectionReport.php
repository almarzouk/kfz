<?php

namespace App\Domain\Inspections\Actions;

use App\Domain\Inspections\States\InspectionReportStatus;
use App\Models\Customer;
use App\Models\InspectionReport;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\WorkOrder;

final class CreateInspectionReport
{
    /**
     * @param array{
     *     customer_id: string,
     *     vehicle_id: string,
     *     work_order_id?: string|null,
     *     mileage_km?: int|null,
     *     fuel_level?: int|null,
     *     warning_lights?: list<string>|null,
     *     damages?: list<array<string, mixed>>|null,
     *     checklist?: array<string, mixed>|null,
     *     valuables_confirmed?: bool|null,
     *     loaner?: array<string, mixed>|null,
     *     wishes?: string|null
     * } $payload
     */
    public function execute(array $payload, User $actor): InspectionReport
    {
        $vehicle = Vehicle::query()->whereKey($payload['vehicle_id'])->firstOrFail();
        /** @var Vehicle $vehicle */
        $customer = Customer::query()->whereKey($payload['customer_id'])->firstOrFail();
        /** @var Customer $customer */
        if ($vehicle->customer_id !== $customer->id) {
            abort(422, 'Fahrzeug gehört nicht zum ausgewählten Kunden.');
        }

        if (isset($payload['work_order_id'])) {
            $workOrder = WorkOrder::query()->whereKey($payload['work_order_id'])->firstOrFail();
            /** @var WorkOrder $workOrder */
            if ($workOrder->vehicle_id !== $vehicle->id || $workOrder->customer_id !== $customer->id) {
                abort(422, 'Auftrag passt nicht zu Kunde und Fahrzeug.');
            }
        }

        return InspectionReport::query()->create([
            'customer_id' => $customer->id,
            'vehicle_id' => $vehicle->id,
            'work_order_id' => $payload['work_order_id'] ?? null,
            'performed_by' => $actor->id,
            'status' => InspectionReportStatus::Draft->value,
            'mileage_km' => $payload['mileage_km'] ?? null,
            'fuel_level' => $payload['fuel_level'] ?? null,
            'warning_lights' => $payload['warning_lights'] ?? [],
            'damages' => $payload['damages'] ?? [],
            'checklist' => $payload['checklist'] ?? [],
            'valuables_confirmed' => $payload['valuables_confirmed'] ?? null,
            'loaner' => $payload['loaner'] ?? null,
            'wishes' => $payload['wishes'] ?? null,
        ]);
    }
}
