<?php

namespace App\Domain\Kiosk;

use App\Models\KioskStation;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class PairKioskStation
{
    public function execute(string $pairingCode): array
    {
        $normalized = strtoupper(trim($pairingCode));
        $hash = hash('sha256', $normalized);

        /** @var KioskStation|null $station */
        $station = KioskStation::withoutCompanyScope()
            ->where('pairing_code_hash', $hash)
            ->whereNull('revoked_at')
            ->whereNull('token_hash')
            ->first();

        if ($station === null || ! $station->isPairingPending()) {
            throw ValidationException::withMessages([
                'pairing_code' => 'Pairing-Code ungültig oder abgelaufen.',
            ]);
        }

        $plainToken = Str::random(64);

        $station->token_hash = hash('sha256', $plainToken);
        $station->pairing_code_hash = null;
        $station->pairing_expires_at = null;
        $station->paired_at = Carbon::now();
        $station->last_seen_at = Carbon::now();
        $station->save();

        $station->loadMissing('company');

        return [
            'station' => $station,
            'station_token' => $plainToken,
        ];
    }
}
