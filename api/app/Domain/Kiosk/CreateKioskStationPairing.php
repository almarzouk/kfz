<?php

namespace App\Domain\Kiosk;

use App\Models\KioskStation;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

final class CreateKioskStationPairing
{
    public function execute(string $name): array
    {
        $pairingCode = strtoupper(Str::random(8));

        $station = KioskStation::query()->create([
            'name' => $name,
            'pairing_code_hash' => hash('sha256', $pairingCode),
            'pairing_expires_at' => Carbon::now()->addMinutes(15),
        ]);

        return [
            'station' => $station,
            'pairing_code' => $pairingCode,
        ];
    }
}
