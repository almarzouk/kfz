<?php

namespace App\Http\Controllers;

use App\Http\Resources\Inventory\PartResource;
use App\Models\Part;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class PartController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('inventory.view');

        $query = Part::query()->with(['supplier', 'defaultLocation'])->orderBy('name');

        if ($request->filled('q')) {
            $term = '%'.$request->string('q').'%';
            $query->where(function ($builder) use ($term): void {
                $builder->where('name', 'ilike', $term)
                    ->orWhere('sku', 'ilike', $term)
                    ->orWhere('ean', 'ilike', $term);
            });
        }

        return PartResource::collection($query->paginate(50));
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize('inventory.manage');

        $validated = $request->validate([
            'sku' => ['nullable', 'string', 'max:80'],
            'name' => ['required', 'string', 'max:160'],
            'category' => ['nullable', 'string', 'max:80'],
            'ean' => ['nullable', 'string', 'max:80'],
            'unit' => ['nullable', 'string', 'max:20'],
            'purchase_price_cents' => ['nullable', 'integer', 'min:0'],
            'sale_price_cents' => ['nullable', 'integer', 'min:0'],
            'min_stock' => ['nullable', 'numeric', 'min:0'],
            'target_stock' => ['nullable', 'numeric', 'min:0'],
            'default_location_id' => ['nullable', 'uuid', 'exists:stock_locations,id'],
            'supplier_id' => ['nullable', 'uuid', 'exists:suppliers,id'],
            'is_stocked' => ['sometimes', 'boolean'],
        ]);

        $part = Part::query()->create($validated);

        return (new PartResource($part->load(['supplier', 'defaultLocation'])))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Part $part): PartResource
    {
        $this->authorize('inventory.view');

        return new PartResource($part->load(['supplier', 'defaultLocation']));
    }

    public function update(Request $request, Part $part): PartResource
    {
        $this->authorize('inventory.manage');

        $validated = $request->validate([
            'sku' => ['sometimes', 'nullable', 'string', 'max:80'],
            'name' => ['sometimes', 'string', 'max:160'],
            'purchase_price_cents' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'sale_price_cents' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'min_stock' => ['sometimes', 'numeric', 'min:0'],
            'target_stock' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'default_location_id' => ['sometimes', 'nullable', 'uuid', 'exists:stock_locations,id'],
            'supplier_id' => ['sometimes', 'nullable', 'uuid', 'exists:suppliers,id'],
            'active' => ['sometimes', 'boolean'],
        ]);

        $part->update($validated);

        return new PartResource($part->fresh(['supplier', 'defaultLocation']));
    }
}
