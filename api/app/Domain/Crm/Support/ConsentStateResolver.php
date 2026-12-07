<?php

namespace App\Domain\Crm\Support;

use App\Models\Customer;
use App\Models\CustomerConsent;
use Illuminate\Support\Collection;

final class ConsentStateResolver
{
    /** @return list<string> */
    public static function channels(): array
    {
        return ['email_marketing', 'sms', 'whatsapp', 'phone'];
    }

    /**
     * @return array<string, array{granted: bool, source: string|null, proof: string|null, changed_at: string|null}>
     */
    public function latestByChannel(Customer $customer): array
    {
        $rows = CustomerConsent::query()
            ->where('customer_id', $customer->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        $latest = [];

        foreach ($rows as $row) {
            if (isset($latest[$row->channel])) {
                continue;
            }

            $latest[$row->channel] = [
                'granted' => $row->granted,
                'source' => $row->source,
                'proof' => $row->proof,
                'changed_at' => $row->created_at?->toIso8601String(),
            ];
        }

        foreach (self::channels() as $channel) {
            $latest[$channel] ??= [
                'granted' => false,
                'source' => null,
                'proof' => null,
                'changed_at' => null,
            ];
        }

        return $latest;
    }

    public function isGranted(Customer $customer, string $channel): bool
    {
        return $this->latestByChannel($customer)[$channel]['granted'] ?? false;
    }

    /**
     * @return Collection<int, CustomerConsent>
     */
    public function historyFor(Customer $customer): Collection
    {
        return CustomerConsent::query()
            ->where('customer_id', $customer->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();
    }
}
