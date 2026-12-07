<?php

namespace App\Domain\Kiosk;

use App\Models\KioskStation;
use Illuminate\Support\Carbon;

final class RevokeKioskStation
{
    public function execute(KioskStation $station): KioskStation
    {
        $station->revoked_at = Carbon::now();
        $station->save();

        return $station->fresh() ?? $station;
    }
}
