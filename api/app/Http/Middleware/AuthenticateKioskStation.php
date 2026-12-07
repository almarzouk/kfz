<?php

namespace App\Http\Middleware;

use App\Models\KioskStation;
use App\Support\Tenancy\CurrentTenant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class AuthenticateKioskStation
{
    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $token = $this->extractToken($request);

        if ($token === null) {
            abort(401, 'Kiosk token missing.');
        }

        $hash = hash('sha256', $token);

        /** @var KioskStation|null $station */
        $station = KioskStation::withoutCompanyScope()
            ->where('token_hash', $hash)
            ->whereNull('revoked_at')
            ->first();

        if ($station === null) {
            abort(401, 'Kiosk station revoked or unknown.');
        }

        $station->last_seen_at = now();
        $station->save();

        $station->loadMissing('company');
        CurrentTenant::set($station->company_id, $station->company);
        CurrentTenant::applyDatabaseContext();

        $request->attributes->set('kiosk_station', $station);

        try {
            return $next($request);
        } finally {
            CurrentTenant::clearDatabaseContext();
            CurrentTenant::forget();
        }
    }

    private function extractToken(Request $request): ?string
    {
        $header = $request->bearerToken();

        if (is_string($header) && $header !== '') {
            return $header;
        }

        $custom = $request->header('X-Kiosk-Token');

        return is_string($custom) && $custom !== '' ? $custom : null;
    }
}
