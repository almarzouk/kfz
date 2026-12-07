<?php

namespace App\Domain\Scheduling\Support;

use App\Models\Appointment;
use App\Models\Company;
use Illuminate\Support\Carbon;

final class IcsCalendarBuilder
{
    public function forAppointment(Appointment $appointment, Company $company): string
    {
        $startsAt = $appointment->starts_at instanceof Carbon
            ? $appointment->starts_at
            : Carbon::parse($appointment->starts_at);
        $endsAt = $appointment->ends_at instanceof Carbon
            ? $appointment->ends_at
            : Carbon::parse($appointment->ends_at);

        $uid = $appointment->id.'@werkstatt-os.de';
        $summary = $appointment->title ?? 'Werkstatt-Termin';
        $location = is_array($company->address)
            ? trim(implode(', ', array_filter([
                $company->address['street'] ?? null,
                trim(($company->address['zip'] ?? '').' '.($company->address['city'] ?? '')),
            ])))
            : $company->name;

        return implode("\r\n", [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//WerkstattOS//Booking//DE',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'BEGIN:VEVENT',
            'UID:'.$uid,
            'DTSTAMP:'.$startsAt->copy()->utc()->format('Ymd\THis\Z'),
            'DTSTART:'.$startsAt->copy()->utc()->format('Ymd\THis\Z'),
            'DTEND:'.$endsAt->copy()->utc()->format('Ymd\THis\Z'),
            'SUMMARY:'.$this->escape($summary),
            'LOCATION:'.$this->escape($location),
            'DESCRIPTION:'.$this->escape('Termin bei '.$company->name),
            'END:VEVENT',
            'END:VCALENDAR',
        ]);
    }

    private function escape(string $value): string
    {
        return str_replace(["\r", "\n", ',', ';'], ['', '\\n', '\\,', '\\;'], $value);
    }
}
