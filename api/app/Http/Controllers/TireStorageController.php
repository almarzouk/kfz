<?php

namespace App\Http\Controllers;

use App\Domain\TireStorage\Actions\RetrieveTireSet;
use App\Domain\TireStorage\Actions\StoreTireSet;
use App\Http\Resources\TireStorage\TireStorageResource;
use App\Models\TireStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class TireStorageController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('tire_storage.view');

        $query = TireStorage::query()
            ->with(['customer', 'vehicle'])
            ->orderByDesc('stored_at');

        if ($request->filled('q')) {
            $term = '%'.$request->string('q').'%';
            $query->whereHas('vehicle', fn ($q) => $q->where('plate', 'ilike', $term));
        }

        if ($request->boolean('stored_only', false)) {
            $query->whereNull('retrieved_at');
        }

        return TireStorageResource::collection($query->paginate(50));
    }

    public function store(Request $request, StoreTireSet $storeTireSet): JsonResponse
    {
        $this->authorize('tire_storage.manage');

        $validated = $request->validate([
            'customer_id' => ['required', 'uuid', 'exists:customers,id'],
            'vehicle_id' => ['required', 'uuid', 'exists:vehicles,id'],
            'season' => ['required', 'in:sommer,winter'],
            'wheels' => ['required', 'array', 'min:1'],
            'wheels.*.position' => ['required', 'string'],
            'wheels.*.tread_mm' => ['nullable', 'numeric'],
            'location_code' => ['nullable', 'string', 'max:40'],
            'fee_cents' => ['nullable', 'integer', 'min:0'],
            'work_order_id' => ['nullable', 'uuid', 'exists:work_orders,id'],
        ]);

        $storage = $storeTireSet->execute($validated);

        return (new TireStorageResource($storage))->response()->setStatusCode(201);
    }

    public function show(TireStorage $tireStorage): TireStorageResource
    {
        $this->authorize('tire_storage.view');

        return new TireStorageResource($tireStorage->load(['customer', 'vehicle']));
    }

    public function retrieve(
        Request $request,
        TireStorage $tireStorage,
        RetrieveTireSet $retrieveTireSet,
    ): TireStorageResource {
        $this->authorize('tire_storage.manage');

        $validated = $request->validate([
            'work_order_id' => ['nullable', 'uuid', 'exists:work_orders,id'],
        ]);

        return new TireStorageResource($retrieveTireSet->execute($tireStorage, $validated));
    }

    public function byToken(string $token): TireStorageResource|JsonResponse
    {
        $this->authorize('tire_storage.view');

        $storage = TireStorage::query()->where('label_token', $token)->first();

        if ($storage === null) {
            return response()->json([
                'type' => 'about:blank',
                'title' => 'Label nicht gefunden',
                'status' => 404,
            ], 404);
        }

        return new TireStorageResource($storage->load(['customer', 'vehicle']));
    }

    public function capacity(): JsonResponse
    {
        $this->authorize('tire_storage.view');

        $rows = TireStorage::query()
            ->whereNull('retrieved_at')
            ->selectRaw('location_code, COUNT(*) as count')
            ->groupBy('location_code')
            ->orderBy('location_code')
            ->get()
            ->map(fn ($row): array => [
                'location_code' => $row->location_code ?? 'unassigned',
                'count' => (int) $row->count,
            ]);

        return response()->json(['data' => $rows]);
    }
}
