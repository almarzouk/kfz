<?php

namespace App\Domain\Scheduling\Actions;

use App\Domain\Scheduling\AppointmentConflictChecker;
use App\Domain\Scheduling\Events\AppointmentBooked;
use App\Domain\Scheduling\States\AppointmentStatus;
use App\Domain\Scheduling\Support\BookingSettingsResolver;
use App\Models\Appointment;
use App\Models\AutomationOccurrence;
use App\Models\BookableService;
use App\Models\Company;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

final class BookAppointment
{
    public function __construct(
        private readonly AppointmentConflictChecker $conflictChecker,
        private readonly BookingSettingsResolver $bookingSettings,
    ) {}

    /**
     * @param array{
     *     bookable_service_id: string,
     *     starts_at: string,
     *     resource_id: string,
     *     customer_id: string,
     *     vehicle_id?: string|null,
     *     source?: string,
     *     automation_occurrence_id?: string|null,
     *     notes?: string|null
     * } $payload
     */
    public function execute(Company $company, array $payload): Appointment
    {
        return DB::transaction(function () use ($company, $payload): Appointment {
            $service = BookableService::query()
                ->where('active', true)
                ->findOrFail($payload['bookable_service_id']);

            $startsAt = Carbon::parse($payload['starts_at']);
            $endsAt = $startsAt->copy()->addMinutes($service->duration_minutes);

            $this->conflictChecker->assertNoOverlap(
                $payload['resource_id'],
                $startsAt,
                $endsAt,
            );

            $settings = $this->bookingSettings->forCompany($company);
            $status = $settings['auto_confirm']
                ? AppointmentStatus::Bestaetigt->value
                : AppointmentStatus::Angefragt->value;

            if (isset($payload['automation_occurrence_id'])) {
                $occurrence = AutomationOccurrence::query()->find($payload['automation_occurrence_id']);
                if ($occurrence !== null && $occurrence->status !== AutomationOccurrence::STATUS_CONVERTED) {
                    // valid occurrence for attribution
                } else {
                    unset($payload['automation_occurrence_id']);
                }
            }

            $appointment = Appointment::query()->create([
                'customer_id' => $payload['customer_id'],
                'vehicle_id' => $payload['vehicle_id'] ?? null,
                'title' => $service->name,
                'service_type' => $service->service_type,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'resource_id' => $payload['resource_id'],
                'status' => $status,
                'source' => $payload['source'] ?? 'portal',
                'automation_occurrence_id' => $payload['automation_occurrence_id'] ?? null,
                'notes' => $payload['notes'] ?? null,
            ]);

            AppointmentBooked::dispatch($appointment);

            return $appointment->fresh(['customer', 'vehicle', 'resource']);
        });
    }
}
