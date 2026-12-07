<?php

namespace App\Http\Controllers;

use App\Http\Resources\Scheduling\BookableServiceResource;
use App\Models\BookableService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class BookableServiceController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $this->authorize('appointments.manage');

        return BookableServiceResource::collection(
            BookableService::query()->orderBy('sort')->get(),
        );
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize('appointments.manage');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'service_type' => ['nullable', 'string', 'max:80'],
            'duration_minutes' => ['required', 'integer', 'min:15', 'max:480'],
            'buffer_minutes' => ['nullable', 'integer', 'min:0', 'max:120'],
            'lead_time_hours' => ['nullable', 'integer', 'min:0', 'max:168'],
            'resource_kind' => ['nullable', 'string', 'max:40'],
            'price_display_cents' => ['nullable', 'integer', 'min:0'],
            'active' => ['sometimes', 'boolean'],
            'sort' => ['nullable', 'integer', 'min:0'],
        ]);

        $service = BookableService::query()->create($validated);

        return (new BookableServiceResource($service))->response()->setStatusCode(201);
    }

    public function update(Request $request, BookableService $bookableService): BookableServiceResource
    {
        $this->authorize('appointments.manage');

        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:120'],
            'duration_minutes' => ['sometimes', 'integer', 'min:15', 'max:480'],
            'buffer_minutes' => ['sometimes', 'integer', 'min:0', 'max:120'],
            'lead_time_hours' => ['sometimes', 'integer', 'min:0', 'max:168'],
            'active' => ['sometimes', 'boolean'],
        ]);

        $bookableService->update($validated);

        return new BookableServiceResource($bookableService);
    }
}
