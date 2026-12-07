<?php

namespace App\Http\Controllers;

use App\Domain\Scheduling\Actions\CreateAppointment;
use App\Domain\Scheduling\Actions\LinkAppointmentWorkOrder;
use App\Domain\Scheduling\Actions\MarkAppointmentNoShow;
use App\Domain\Scheduling\Actions\UpdateAppointment;
use App\Http\Resources\Scheduling\AppointmentResource;
use App\Models\Appointment;
use App\Models\WorkOrder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Carbon;

final class AppointmentController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('appointments.view');

        $validated = $request->validate([
            'from' => ['required', 'date'],
            'to' => ['required', 'date'],
            'resource_id' => ['sometimes', 'uuid', 'exists:resources,id'],
            'status' => ['sometimes', 'string', 'max:40'],
        ]);

        $query = Appointment::query()
            ->with(['customer', 'vehicle', 'workOrder', 'resource'])
            ->where('starts_at', '<', Carbon::parse($validated['to']))
            ->where('ends_at', '>', Carbon::parse($validated['from']))
            ->orderBy('starts_at');

        if (isset($validated['resource_id'])) {
            $query->where('resource_id', $validated['resource_id']);
        }

        if (isset($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        return AppointmentResource::collection($query->get());
    }

    public function show(Appointment $appointment): AppointmentResource
    {
        $this->authorize('appointments.view');

        $appointment->load(['customer', 'vehicle', 'workOrder', 'resource']);

        return new AppointmentResource($appointment);
    }

    public function store(Request $request, CreateAppointment $createAppointment): JsonResponse
    {
        $this->authorize('appointments.manage');

        $validated = $request->validate([
            'customer_id' => ['nullable', 'uuid', 'exists:customers,id'],
            'vehicle_id' => ['nullable', 'uuid', 'exists:vehicles,id'],
            'work_order_id' => ['nullable', 'uuid', 'exists:work_orders,id'],
            'title' => ['nullable', 'string', 'max:160'],
            'service_type' => ['nullable', 'string', 'max:80'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'resource_id' => ['required', 'uuid', 'exists:resources,id'],
            'assigned_user_id' => ['nullable', 'uuid', 'exists:users,id'],
            'status' => ['sometimes', 'string', 'max:40'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $appointment = $createAppointment->execute($validated);
        $appointment->load(['customer', 'vehicle', 'workOrder', 'resource']);

        return (new AppointmentResource($appointment))
            ->response()
            ->setStatusCode(201);
    }

    public function update(
        Request $request,
        Appointment $appointment,
        UpdateAppointment $updateAppointment,
    ): AppointmentResource {
        $this->authorize('appointments.manage');

        $validated = $request->validate([
            'customer_id' => ['nullable', 'uuid', 'exists:customers,id'],
            'vehicle_id' => ['nullable', 'uuid', 'exists:vehicles,id'],
            'work_order_id' => ['nullable', 'uuid', 'exists:work_orders,id'],
            'title' => ['nullable', 'string', 'max:160'],
            'service_type' => ['nullable', 'string', 'max:80'],
            'starts_at' => ['sometimes', 'date'],
            'ends_at' => ['sometimes', 'date', 'after:starts_at'],
            'resource_id' => ['sometimes', 'uuid', 'exists:resources,id'],
            'assigned_user_id' => ['nullable', 'uuid', 'exists:users,id'],
            'status' => ['sometimes', 'string', 'max:40'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $appointment = $updateAppointment->execute($appointment, $validated);
        $appointment->load(['customer', 'vehicle', 'workOrder', 'resource']);

        return new AppointmentResource($appointment);
    }

    public function markNoShow(
        Appointment $appointment,
        MarkAppointmentNoShow $markAppointmentNoShow,
    ): AppointmentResource {
        $this->authorize('appointments.manage');

        $appointment = $markAppointmentNoShow->execute($appointment);
        $appointment->load(['customer', 'vehicle', 'workOrder', 'resource']);

        return new AppointmentResource($appointment);
    }

    public function linkWorkOrder(
        Request $request,
        Appointment $appointment,
        LinkAppointmentWorkOrder $linkAppointmentWorkOrder,
    ): AppointmentResource {
        $this->authorize('appointments.manage');

        $validated = $request->validate([
            'work_order_id' => ['required', 'uuid', 'exists:work_orders,id'],
        ]);

        $workOrder = WorkOrder::query()->whereKey($validated['work_order_id'])->firstOrFail();
        /** @var WorkOrder $workOrder */
        $appointment = $linkAppointmentWorkOrder->execute($appointment, $workOrder);
        $appointment->load(['customer', 'vehicle', 'workOrder', 'resource']);

        return new AppointmentResource($appointment);
    }
}
