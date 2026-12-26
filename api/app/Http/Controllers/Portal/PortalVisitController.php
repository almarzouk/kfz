<?php

namespace App\Http\Controllers\Portal;

use App\Domain\Scheduling\States\AppointmentStatus;
use App\Domain\WorkOrders\States\WorkOrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Portal\Concerns\ResolvesPortalCustomer;
use App\Models\Appointment;
use App\Models\Vehicle;
use App\Models\WorkOrder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Where the customer's own vehicles are right now: the station of the open
 * order and the next appointment. No prices, notes or staff names.
 */
final class PortalVisitController extends Controller
{
    use ResolvesPortalCustomer;

    public function __invoke(Request $request): JsonResponse
    {
        $account = $this->portalAccount($request);

        $orders = WorkOrder::query()
            ->where('customer_id', $account->customer_id)
            ->whereNotNull('vehicle_id')
            ->whereNotIn('status', [
                WorkOrderStatus::Abgeschlossen->value,
                WorkOrderStatus::Storniert->value,
                WorkOrderStatus::Abgelehnt->value,
            ])
            ->orderByDesc('created_at')
            ->get()
            ->unique('vehicle_id')
            ->keyBy('vehicle_id');

        $appointments = Appointment::query()
            ->where('customer_id', $account->customer_id)
            ->whereNotNull('vehicle_id')
            ->where('ends_at', '>=', now())
            ->whereIn('status', AppointmentStatus::missedCandidates())
            ->orderBy('starts_at')
            ->get()
            ->unique('vehicle_id')
            ->keyBy('vehicle_id');

        $vehicles = Vehicle::query()
            ->where('customer_id', $account->customer_id)
            ->orderBy('plate')
            ->get();

        return response()->json([
            'data' => $vehicles->map(function (Vehicle $vehicle) use ($orders, $appointments): array {
                $order = $orders->get($vehicle->id);
                $appointment = $appointments->get($vehicle->id);

                return [
                    'vehicle_id' => $vehicle->id,
                    'plate' => $vehicle->plate,
                    'brand' => $vehicle->brand,
                    'model' => $vehicle->model,
                    'color' => $vehicle->color,
                    'next_hu_at' => $vehicle->next_hu_at?->toDateString(),
                    'order' => $order === null ? null : [
                        'number' => $order->number,
                        'step' => $this->step($order->status),
                        'updated_at' => $order->updated_at?->toIso8601String(),
                    ],
                    'appointment' => $appointment === null ? null : [
                        'id' => $appointment->id,
                        'title' => $appointment->title,
                        'starts_at' => $appointment->starts_at->toIso8601String(),
                        'ends_at' => $appointment->ends_at->toIso8601String(),
                    ],
                ];
            })->values()->all(),
        ]);
    }

    private function step(string $status): string
    {
        return match (WorkOrderStatus::tryFrom($status)) {
            WorkOrderStatus::FahrzeugAngenommen, WorkOrderStatus::Diagnose => 'inspection',
            WorkOrderStatus::KvaVersendet => 'approval',
            WorkOrderStatus::FreigabeErhalten, WorkOrderStatus::InArbeit, WorkOrderStatus::Qualitaetskontrolle => 'work',
            WorkOrderStatus::FertigZurAbholung => 'pickup',
            default => 'planned',
        };
    }
}
