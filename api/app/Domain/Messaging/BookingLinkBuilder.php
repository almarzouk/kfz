<?php

namespace App\Domain\Messaging;

use App\Models\Company;
use App\Models\Vehicle;

final class BookingLinkBuilder
{
    public function forVehicle(Company $company, Vehicle $vehicle, ?string $occurrenceId = null): string
    {
        $base = rtrim((string) config('app.frontend_url', config('app.url', 'http://localhost:3000')), '/');
        $query = http_build_query(array_filter([
            'vehicle' => $vehicle->id,
            'occurrence' => $occurrenceId,
        ]));

        return $base.'/w/'.$company->slug.'/termin'.($query !== '' ? '?'.$query : '');
    }
}
