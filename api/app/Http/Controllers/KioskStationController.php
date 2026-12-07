<?php

namespace App\Http\Controllers;

use App\Domain\Kiosk\CreateKioskStationPairing;
use App\Domain\Kiosk\RevokeKioskStation;
use App\Http\Resources\Kiosk\KioskStationResource;
use App\Models\KioskStation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class KioskStationController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $this->authorize('settings.manage');

        $stations = KioskStation::query()
            ->orderByDesc('created_at')
            ->get();

        return KioskStationResource::collection($stations);
    }

    public function store(Request $request, CreateKioskStationPairing $createPairing): JsonResponse
    {
        $this->authorize('settings.manage');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
        ]);

        $result = $createPairing->execute($validated['name']);

        return response()->json([
            'data' => [
                'station' => new KioskStationResource($result['station']),
                'pairing_code' => $result['pairing_code'],
            ],
        ], 201);
    }

    public function revoke(string $kioskStation, RevokeKioskStation $revoke): KioskStationResource
    {
        $this->authorize('settings.manage');

        $station = KioskStation::query()->findOrFail($kioskStation);
        $station = $revoke->execute($station);

        return new KioskStationResource($station);
    }
}
