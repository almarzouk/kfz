<?php

namespace App\Http\Controllers;

use App\Domain\Portal\Support\PortalBrandingResolver;
use App\Domain\Scheduling\Actions\BookAppointment;
use App\Domain\Scheduling\SlotEngine;
use App\Domain\Scheduling\Support\BookingSettingsResolver;
use App\Http\Resources\Scheduling\AppointmentResource;
use App\Http\Resources\Scheduling\BookableServiceResource;
use App\Models\BookableService;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Vehicle;
use App\Support\Tenancy\CurrentTenant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class PublicBookingController extends Controller
{
    public function show(string $slug, PortalBrandingResolver $brandingResolver, BookingSettingsResolver $settings): JsonResponse
    {
        $company = $this->resolvePublicCompany($slug, $settings);

        return $this->runInTenant($company, function () use ($company, $brandingResolver): JsonResponse {
            return response()->json([
                'data' => [
                    'company' => ['id' => $company->id, 'name' => $company->name, 'slug' => $company->slug],
                    'branding' => $brandingResolver->forCompany($company),
                    'services' => BookableServiceResource::collection(
                        BookableService::query()->where('active', true)->orderBy('sort')->get(),
                    ),
                ],
            ]);
        });
    }

    public function slots(Request $request, string $slug, SlotEngine $slotEngine, BookingSettingsResolver $settings): JsonResponse
    {
        $company = $this->resolvePublicCompany($slug, $settings);

        $validated = $request->validate([
            'service_id' => ['required', 'uuid'],
            'from' => ['required', 'date'],
            'to' => ['required', 'date', 'after:from'],
        ]);

        return $this->runInTenant($company, function () use ($slotEngine, $company, $validated): JsonResponse {
            $service = BookableService::query()->where('active', true)->findOrFail($validated['service_id']);

            return response()->json([
                'data' => $slotEngine->availableSlots(
                    $company,
                    $service,
                    Carbon::parse($validated['from']),
                    Carbon::parse($validated['to']),
                ),
            ]);
        });
    }

    public function store(Request $request, string $slug, BookAppointment $bookAppointment, BookingSettingsResolver $settings): JsonResponse
    {
        $company = $this->resolvePublicCompany($slug, $settings);

        $validated = $request->validate([
            'bookable_service_id' => ['required', 'uuid'],
            'starts_at' => ['required', 'date'],
            'resource_id' => ['required', 'uuid'],
            'customer_name' => ['required', 'string', 'max:160'],
            'email' => ['required', 'email'],
            'phone' => ['nullable', 'string', 'max:40'],
            'plate' => ['nullable', 'string', 'max:20'],
            'vehicle_id' => ['nullable', 'uuid'],
            'occurrence' => ['nullable', 'uuid'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        return $this->runInTenant($company, function () use ($bookAppointment, $company, $validated): JsonResponse {
            $customer = Customer::query()->firstOrCreate(
                ['email' => $validated['email']],
                ['first_name' => $validated['customer_name'], 'phone' => $validated['phone'] ?? null],
            );

            $vehicleId = $validated['vehicle_id'] ?? null;
            if ($vehicleId === null && filled($validated['plate'] ?? null)) {
                $vehicle = Vehicle::query()->firstOrCreate(
                    ['plate' => strtoupper(trim($validated['plate']))],
                    ['customer_id' => $customer->id],
                );
                $vehicleId = $vehicle->id;
            }

            $appointment = $bookAppointment->execute($company, [
                'bookable_service_id' => $validated['bookable_service_id'],
                'starts_at' => $validated['starts_at'],
                'resource_id' => $validated['resource_id'],
                'customer_id' => $customer->id,
                'vehicle_id' => $vehicleId,
                'source' => 'public',
                'automation_occurrence_id' => $validated['occurrence'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ]);

            return (new AppointmentResource($appointment))
                ->response()
                ->setStatusCode(201);
        });
    }

    private function resolvePublicCompany(string $slug, BookingSettingsResolver $settings): Company
    {
        $company = Company::query()->where('slug', $slug)->first();

        if ($company === null || ! $settings->forCompany($company)['public_enabled']) {
            throw new NotFoundHttpException;
        }

        return $company;
    }

    /** @template T */
    private function runInTenant(Company $company, callable $callback): mixed
    {
        CurrentTenant::set($company->id, $company);
        CurrentTenant::applyDatabaseContext();

        try {
            return $callback();
        } finally {
            CurrentTenant::clearDatabaseContext();
            CurrentTenant::forget();
        }
    }
}
