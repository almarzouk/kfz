<?php

namespace App\Http\Controllers;

use App\Domain\Vehicles\VehicleTimelineQuery;
use App\Models\Vehicle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VehicleTimelineController extends Controller
{
    public function show(Request $request, Vehicle $vehicle, VehicleTimelineQuery $timelineQuery): JsonResponse
    {
        $this->authorize('vehicles.view');

        $validated = $request->validate([
            'limit' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $items = $timelineQuery->forVehicle($vehicle, $validated['limit'] ?? 50);

        return response()->json([
            'data' => $items->all(),
        ]);
    }
}
