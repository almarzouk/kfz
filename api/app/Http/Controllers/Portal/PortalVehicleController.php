<?php

namespace App\Http\Controllers\Portal;

use App\Domain\Vehicles\VehicleTimelinePortalSerializer;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Portal\Concerns\ResolvesPortalCustomer;
use App\Http\Resources\Portal\PortalVehicleResource;
use App\Models\Vehicle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class PortalVehicleController extends Controller
{
    use ResolvesPortalCustomer;

    public function index(Request $request): JsonResponse
    {
        $account = $this->portalAccount($request);

        $vehicles = Vehicle::query()
            ->where('customer_id', $account->customer_id)
            ->orderBy('plate')
            ->get();

        return response()->json([
            'data' => PortalVehicleResource::collection($vehicles)->resolve(),
        ]);
    }

    public function timeline(
        Request $request,
        Vehicle $vehicle,
        VehicleTimelinePortalSerializer $serializer,
    ): JsonResponse {
        $account = $this->portalAccount($request);
        $this->authorizePortalVehicle($account, $vehicle);

        $validated = $request->validate([
            'limit' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        return response()->json([
            'data' => [
                'vehicle' => (new PortalVehicleResource($vehicle))->resolve(),
                'items' => $serializer
                    ->forVehicle($vehicle, (int) ($validated['limit'] ?? 50))
                    ->values()
                    ->all(),
            ],
        ]);
    }
}
