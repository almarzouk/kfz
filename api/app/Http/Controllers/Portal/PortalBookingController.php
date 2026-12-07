<?php

namespace App\Http\Controllers\Portal;

use App\Domain\Scheduling\Actions\BookAppointment;
use App\Domain\Scheduling\Actions\CancelAppointment;
use App\Domain\Scheduling\Actions\RescheduleAppointment;
use App\Domain\Scheduling\SlotEngine;
use App\Domain\Scheduling\Support\IcsCalendarBuilder;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Portal\Concerns\ResolvesPortalCustomer;
use App\Http\Resources\Scheduling\AppointmentResource;
use App\Http\Resources\Scheduling\BookableServiceResource;
use App\Models\Appointment;
use App\Models\BookableService;
use App\Models\Company;
use App\Models\PortalAccount;
use App\Models\Vehicle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;

final class PortalBookingController extends Controller
{
    use ResolvesPortalCustomer;

    public function services(Request $request): JsonResponse
    {
        $this->portalAccount($request);

        return response()->json([
            'data' => BookableServiceResource::collection(
                BookableService::query()->where('active', true)->orderBy('sort')->get(),
            ),
        ]);
    }

    public function slots(Request $request, SlotEngine $slotEngine): JsonResponse
    {
        $account = $this->portalAccount($request);
        $company = Company::query()->findOrFail($account->company_id);

        $validated = $request->validate([
            'service_id' => ['required', 'uuid'],
            'from' => ['required', 'date'],
            'to' => ['required', 'date', 'after:from'],
        ]);

        $service = BookableService::query()->where('active', true)->findOrFail($validated['service_id']);

        return response()->json([
            'data' => $slotEngine->availableSlots(
                $company,
                $service,
                Carbon::parse($validated['from']),
                Carbon::parse($validated['to']),
            ),
        ]);
    }

    public function store(Request $request, BookAppointment $bookAppointment): JsonResponse
    {
        $account = $this->portalAccount($request);
        $customer = $account->customer;
        $company = Company::query()->findOrFail($account->company_id);

        $validated = $request->validate([
            'bookable_service_id' => ['required', 'uuid'],
            'starts_at' => ['required', 'date'],
            'resource_id' => ['required', 'uuid'],
            'vehicle_id' => ['nullable', 'uuid', 'exists:vehicles,id'],
            'occurrence' => ['nullable', 'uuid'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        if (isset($validated['vehicle_id'])) {
            $vehicle = Vehicle::query()->findOrFail($validated['vehicle_id']);
            $this->authorizePortalVehicle($account, $vehicle);
        }

        $appointment = $bookAppointment->execute($company, [
            'bookable_service_id' => $validated['bookable_service_id'],
            'starts_at' => $validated['starts_at'],
            'resource_id' => $validated['resource_id'],
            'customer_id' => $customer->id,
            'vehicle_id' => $validated['vehicle_id'] ?? null,
            'source' => 'portal',
            'automation_occurrence_id' => $validated['occurrence'] ?? null,
            'notes' => $validated['notes'] ?? null,
        ]);

        return (new AppointmentResource($appointment))->response()->setStatusCode(201);
    }

    public function cancel(Request $request, Appointment $appointment, CancelAppointment $cancelAppointment): AppointmentResource
    {
        $account = $this->portalAccount($request);
        $this->authorizePortalAppointment($account, $appointment);

        return new AppointmentResource($cancelAppointment->execute($appointment, $request->input('reason')));
    }

    public function reschedule(
        Request $request,
        Appointment $appointment,
        RescheduleAppointment $rescheduleAppointment,
    ): AppointmentResource {
        $account = $this->portalAccount($request);
        $this->authorizePortalAppointment($account, $appointment);

        $validated = $request->validate([
            'starts_at' => ['required', 'date'],
            'resource_id' => ['required', 'uuid', 'exists:resources,id'],
        ]);

        return new AppointmentResource($rescheduleAppointment->execute($appointment, $validated));
    }

    public function ics(Request $request, Appointment $appointment, IcsCalendarBuilder $icsBuilder): Response
    {
        $account = $this->portalAccount($request);
        $this->authorizePortalAppointment($account, $appointment);
        $company = Company::query()->findOrFail($account->company_id);

        return response($icsBuilder->forAppointment($appointment, $company), 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="termin.ics"',
        ]);
    }

    private function authorizePortalAppointment(PortalAccount $account, Appointment $appointment): void
    {
        if ($appointment->customer_id !== $account->customer_id) {
            abort(404);
        }
    }
}
