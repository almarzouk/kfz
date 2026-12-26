<?php

namespace App\Http\Controllers;

use App\Domain\WorkOrders\States\WorkOrderStatus;
use App\Http\Resources\Scheduling\AppointmentResource;
use App\Models\Appointment;
use App\Models\Availability;
use App\Models\WorkOrder;
use App\Models\WorkshopResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

final class PlantafelController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $this->authorize('appointments.view');

        $validated = $request->validate([
            'from' => ['required', 'date'],
            'to' => ['required', 'date', 'after:from'],
        ]);

        $from = Carbon::parse($validated['from']);
        $to = Carbon::parse($validated['to']);

        $resources = WorkshopResource::query()->orderBy('name')->get();
        $appointments = Appointment::query()
            ->with(['customer', 'vehicle', 'workOrder', 'resource'])
            ->where('starts_at', '<', $to)
            ->where('ends_at', '>', $from)
            ->orderBy('starts_at')
            ->get();

        $absences = Availability::query()
            ->whereNotNull('approved_by')
            ->where('starts_on', '<=', $to->toDateString())
            ->where('ends_on', '>=', $from->toDateString())
            ->with('employee')
            ->get()
            ->map(fn (Availability $a): array => [
                'id' => $a->id,
                'employee_name' => $a->employee?->displayName(),
                'starts_on' => $a->starts_on?->toDateString(),
                'ends_on' => $a->ends_on?->toDateString(),
            ]);

        $scheduledWorkOrderIds = Appointment::query()
            ->whereNotNull('work_order_id')
            ->where('starts_at', '>=', $from)
            ->pluck('work_order_id');

        $unscheduled = WorkOrder::query()
            ->whereNull('completed_at')
            ->whereNotIn('status', [
                WorkOrderStatus::Abgeschlossen->value,
                WorkOrderStatus::Storniert->value,
                WorkOrderStatus::Abgelehnt->value,
            ])
            ->whereNotIn('id', $scheduledWorkOrderIds)
            ->with(['customer', 'vehicle'])
            ->orderByDesc('created_at')
            ->limit(30)
            ->get()
            ->map(fn (WorkOrder $wo): array => [
                'id' => $wo->id,
                'number' => $wo->number,
                'status' => $wo->status,
                'customer_name' => trim(($wo->customer?->first_name ?? '').' '.($wo->customer?->last_name ?? '')),
                'vehicle_plate' => $wo->vehicle?->plate,
                'vehicle_label' => trim(($wo->vehicle->brand ?? '').' '.($wo->vehicle->model ?? '')),
                'vehicle_color' => $wo->vehicle?->color,
                'created_at' => $wo->created_at?->toIso8601String(),
            ]);

        return response()->json([
            'data' => [
                'resources' => $resources,
                'appointments' => AppointmentResource::collection($appointments),
                'absences' => $absences,
                'unscheduled' => $unscheduled,
            ],
        ]);
    }
}
