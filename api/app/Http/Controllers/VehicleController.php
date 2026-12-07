<?php

namespace App\Http\Controllers;

use App\Domain\Vehicles\Actions\RecordMileage;
use App\Domain\Vehicles\Actions\TransferVehicle;
use App\Domain\Vehicles\Support\DuplicatePlateDetector;
use App\Domain\Vehicles\Support\KbaLookup;
use App\Domain\Vehicles\Support\PlateNormalizer;
use App\Domain\Vehicles\Support\VehicleSearch;
use App\Http\Requests\Vehicles\StoreMileageLogRequest;
use App\Http\Requests\Vehicles\StoreVehicleRequest;
use App\Http\Requests\Vehicles\TransferVehicleRequest;
use App\Http\Requests\Vehicles\UpdateVehicleRequest;
use App\Http\Resources\Vehicles\MileageLogResource;
use App\Http\Resources\Vehicles\VehicleOwnershipTransferResource;
use App\Http\Resources\Vehicles\VehicleResource;
use App\Models\MileageLog;
use App\Models\Vehicle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class VehicleController extends Controller
{
    public function index(Request $request, VehicleSearch $search): AnonymousResourceCollection
    {
        $this->authorize('vehicles.view');

        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'customer_id' => ['nullable', 'uuid'],
            'status' => ['nullable', 'in:active,sold,scrapped'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Vehicle::query()
            ->with('customer')
            ->with(['mileageLogs' => fn ($builder) => $builder->orderByDesc('recorded_at')->limit(1)])
            ->orderByDesc('updated_at');

        if (! empty($validated['customer_id'])) {
            $query->where('customer_id', $validated['customer_id']);
        }

        if (! empty($validated['status'])) {
            $query->where('status', $validated['status']);
        } else {
            $query->where('status', 'active');
        }

        $search->apply($query, $validated['q'] ?? null);

        return VehicleResource::collection(
            $query->paginate($validated['per_page'] ?? 25)->withQueryString(),
        );
    }

    public function store(
        StoreVehicleRequest $request,
        PlateNormalizer $plateNormalizer,
        DuplicatePlateDetector $duplicateDetector,
        KbaLookup $kbaLookup,
    ): JsonResponse {
        $this->authorize('vehicles.manage');

        $payload = $this->preparePayload($request->validated(), $plateNormalizer, $kbaLookup);
        $vehicle = Vehicle::query()->create($payload);
        $duplicates = $duplicateDetector->findActiveByPlate($vehicle->plate, $vehicle->id);

        return response()->json([
            'data' => new VehicleResource($vehicle->load('customer')),
            'meta' => [
                'duplicate_warnings' => VehicleResource::collection($duplicates)->resolve(),
            ],
        ], 201);
    }

    public function show(Vehicle $vehicle): VehicleResource
    {
        $this->authorize('vehicles.view');

        $vehicle->load([
            'customer',
            'mileageLogs' => fn ($builder) => $builder->orderByDesc('recorded_at')->limit(1),
            'ownershipTransfers' => fn ($builder) => $builder->orderByDesc('transferred_at'),
        ]);

        return new VehicleResource($vehicle);
    }

    public function update(
        UpdateVehicleRequest $request,
        Vehicle $vehicle,
        PlateNormalizer $plateNormalizer,
        DuplicatePlateDetector $duplicateDetector,
        KbaLookup $kbaLookup,
    ): JsonResponse {
        $this->authorize('vehicles.manage');

        $payload = $this->preparePayload($request->validated(), $plateNormalizer, $kbaLookup);
        $vehicle->update($payload);
        $vehicle->refresh()->load('customer');
        $duplicates = $duplicateDetector->findActiveByPlate($vehicle->plate, $vehicle->id);

        return response()->json([
            'data' => new VehicleResource($vehicle),
            'meta' => [
                'duplicate_warnings' => VehicleResource::collection($duplicates)->resolve(),
            ],
        ]);
    }

    public function destroy(Vehicle $vehicle): JsonResponse
    {
        $this->authorize('vehicles.manage');

        $vehicle->delete();

        return response()->json(null, 204);
    }

    public function duplicateCheck(Request $request, DuplicatePlateDetector $duplicateDetector): JsonResponse
    {
        $this->authorize('vehicles.view');

        $validated = $request->validate([
            'plate' => ['required', 'string', 'max:20'],
            'exclude_id' => ['nullable', 'uuid'],
        ]);

        $duplicates = $duplicateDetector->findActiveByPlate(
            $validated['plate'],
            $validated['exclude_id'] ?? null,
        );

        return response()->json([
            'data' => VehicleResource::collection($duplicates)->resolve(),
        ]);
    }

    public function transfer(
        TransferVehicleRequest $request,
        Vehicle $vehicle,
        TransferVehicle $transferVehicle,
    ): JsonResponse {
        $this->authorize('vehicles.manage');

        $result = $transferVehicle->execute(
            $vehicle,
            $request->validated('to_customer_id'),
            $this->staffUser($request),
            $request->validated('notes'),
        );

        return response()->json([
            'data' => new VehicleResource($result['vehicle']->load('customer')),
            'meta' => [
                'transfer' => new VehicleOwnershipTransferResource($result['transfer']),
            ],
        ]);
    }

    public function storeMileage(
        StoreMileageLogRequest $request,
        Vehicle $vehicle,
        RecordMileage $recordMileage,
    ): JsonResponse {
        $this->authorize('vehicles.manage');

        $validated = $request->validated();
        $result = $recordMileage->execute(
            $vehicle,
            $validated['km'],
            $validated['source'] ?? MileageLog::SOURCE_MANUAL,
            $this->staffUser($request),
            isset($validated['recorded_at']) ? new \DateTimeImmutable($validated['recorded_at']) : null,
        );

        return response()->json([
            'data' => new MileageLogResource($result['log']),
            'meta' => [
                'warning' => $result['warning'],
            ],
        ], 201);
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function preparePayload(
        array $validated,
        PlateNormalizer $plateNormalizer,
        KbaLookup $kbaLookup,
    ): array {
        if (isset($validated['plate'])) {
            $validated['plate'] = $plateNormalizer->format($validated['plate']) ?? strtoupper($validated['plate']);
        }

        if (isset($validated['vin']) && $validated['vin'] === '') {
            $validated['vin'] = null;
        }

        if (isset($validated['hsn'])) {
            $validated['hsn'] = $kbaLookup->normalizeHsn($validated['hsn']);
        }

        if (isset($validated['tsn'])) {
            $validated['tsn'] = $kbaLookup->normalizeTsn($validated['tsn']);
        }

        if (
            ! empty($validated['hsn'])
            && (empty($validated['brand']) || empty($validated['model']))
        ) {
            $lookup = $kbaLookup->lookup($validated['hsn'], $validated['tsn'] ?? null);

            if ($lookup !== null) {
                foreach (['brand', 'model', 'variant', 'fuel_type', 'power_kw', 'engine_code'] as $field) {
                    if (empty($validated[$field]) && ! empty($lookup[$field])) {
                        $validated[$field] = $lookup[$field];
                    }
                }
            }
        }

        return $validated;
    }
}
