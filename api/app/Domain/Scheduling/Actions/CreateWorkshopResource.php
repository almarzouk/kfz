<?php

namespace App\Domain\Scheduling\Actions;

use App\Models\WorkshopResource;

final class CreateWorkshopResource
{
    /**
     * @param array{
     *     name: string,
     *     kind?: string,
     *     capacity?: int,
     *     active?: bool,
     *     sort?: int
     * } $payload
     */
    public function execute(array $payload): WorkshopResource
    {
        return WorkshopResource::query()->create([
            'name' => $payload['name'],
            'kind' => $payload['kind'] ?? 'lift',
            'capacity' => $payload['capacity'] ?? 1,
            'active' => $payload['active'] ?? true,
            'sort' => $payload['sort'] ?? 0,
        ]);
    }
}
