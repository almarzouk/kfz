<?php

namespace App\Http\Controllers;

use App\Domain\Scheduling\Actions\CreateWorkshopResource;
use App\Domain\Scheduling\Actions\UpdateWorkshopResource;
use App\Http\Resources\Scheduling\WorkshopResourceResource;
use App\Models\WorkshopResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class WorkshopResourceController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('appointments.view');

        $validated = $request->validate([
            'active' => ['sometimes', 'boolean'],
        ]);

        $query = WorkshopResource::query()->orderBy('sort')->orderBy('name');

        if (array_key_exists('active', $validated)) {
            $query->where('active', $validated['active']);
        }

        return WorkshopResourceResource::collection($query->get());
    }

    public function store(Request $request, CreateWorkshopResource $createWorkshopResource): JsonResponse
    {
        $this->authorize('appointments.manage');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'kind' => ['sometimes', 'string', 'max:40'],
            'capacity' => ['sometimes', 'integer', 'min:1', 'max:10'],
            'active' => ['sometimes', 'boolean'],
            'sort' => ['sometimes', 'integer', 'min:0'],
        ]);

        $resource = $createWorkshopResource->execute($validated);

        return (new WorkshopResourceResource($resource))
            ->response()
            ->setStatusCode(201);
    }

    public function update(
        Request $request,
        WorkshopResource $resource,
        UpdateWorkshopResource $updateWorkshopResource,
    ): WorkshopResourceResource {
        $this->authorize('appointments.manage');

        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:120'],
            'kind' => ['sometimes', 'string', 'max:40'],
            'capacity' => ['sometimes', 'integer', 'min:1', 'max:10'],
            'active' => ['sometimes', 'boolean'],
            'sort' => ['sometimes', 'integer', 'min:0'],
        ]);

        return new WorkshopResourceResource($updateWorkshopResource->execute($resource, $validated));
    }
}
