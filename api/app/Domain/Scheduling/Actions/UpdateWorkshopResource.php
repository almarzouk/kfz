<?php

namespace App\Domain\Scheduling\Actions;

use App\Models\WorkshopResource;

final class UpdateWorkshopResource
{
    /**
     * @param array{
     *     name?: string,
     *     kind?: string,
     *     capacity?: int,
     *     active?: bool,
     *     sort?: int
     * } $payload
     */
    public function execute(WorkshopResource $resource, array $payload): WorkshopResource
    {
        $resource->fill(array_filter([
            'name' => $payload['name'] ?? null,
            'kind' => $payload['kind'] ?? null,
            'capacity' => $payload['capacity'] ?? null,
            'active' => $payload['active'] ?? null,
            'sort' => $payload['sort'] ?? null,
        ], fn ($value): bool => $value !== null));

        $resource->save();

        return $resource->refresh();
    }
}
