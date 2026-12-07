<?php

namespace App\Domain\TireStorage\Actions;

use App\Domain\TireStorage\Support\TireStorageTokenGenerator;
use App\Models\TireStorage;
use App\Models\WorkOrderTask;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

final class StoreTireSet
{
    public function __construct(private readonly TireStorageTokenGenerator $tokenGenerator) {}

    /**
     * @param array{
     *     customer_id: string,
     *     vehicle_id: string,
     *     season: string,
     *     wheels: array<int, array<string, mixed>>,
     *     location_code?: string|null,
     *     fee_cents?: int|null,
     *     photos_media_ids?: array<int, string>|null,
     *     work_order_id?: string|null,
     *     stored_at?: string|null
     * } $payload
     */
    public function execute(array $payload): TireStorage
    {
        return DB::transaction(function () use ($payload): TireStorage {
            $storage = TireStorage::query()->create([
                'customer_id' => $payload['customer_id'],
                'vehicle_id' => $payload['vehicle_id'],
                'work_order_id' => $payload['work_order_id'] ?? null,
                'season' => $payload['season'],
                'wheels' => $payload['wheels'],
                'location_code' => $payload['location_code'] ?? null,
                'fee_cents' => $payload['fee_cents'] ?? null,
                'photos_media_ids' => $payload['photos_media_ids'] ?? null,
                'label_token' => $this->tokenGenerator->generate(),
                'stored_at' => isset($payload['stored_at'])
                    ? Carbon::parse($payload['stored_at'])->toDateString()
                    : now()->toDateString(),
            ]);

            $this->maybeCreateLowTreadTask($storage);

            return $storage->fresh(['customer', 'vehicle']);
        });
    }

    private function maybeCreateLowTreadTask(TireStorage $storage): void
    {
        if ($storage->work_order_id === null) {
            return;
        }

        $hasLowTread = collect($storage->wheels)->contains(
            fn (array $wheel): bool => isset($wheel['tread_mm']) && (float) $wheel['tread_mm'] < 3,
        );

        if (! $hasLowTread) {
            return;
        }

        WorkOrderTask::query()->create([
            'work_order_id' => $storage->work_order_id,
            'title' => 'Neue Reifen anbieten (Profiltiefe < 3 mm)',
            'source' => WorkOrderTask::SOURCE_MANUAL,
            'due_at' => now(),
            'created_at' => now(),
        ]);
    }
}
