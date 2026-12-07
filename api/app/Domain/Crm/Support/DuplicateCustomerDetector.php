<?php

namespace App\Domain\Crm\Support;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

final class DuplicateCustomerDetector
{
    public static function normalizePhone(?string $phone): ?string
    {
        if ($phone === null || trim($phone) === '') {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $phone);

        return $digits !== '' ? $digits : null;
    }

    /**
     * @return Collection<int, Customer>
     */
    public function findByPhone(?string $phone, ?string $mobile, ?string $excludeId = null): Collection
    {
        $normalizedPhone = self::normalizePhone($phone);
        $normalizedMobile = self::normalizePhone($mobile);
        $needles = array_values(array_unique(array_filter([$normalizedPhone, $normalizedMobile])));

        if ($needles === []) {
            return new Collection;
        }

        $query = Customer::query()->whereNull('archived_at');

        if ($excludeId !== null) {
            $query->where('id', '!=', $excludeId);
        }

        if (DB::connection()->getDriverName() === 'pgsql') {
            return $query
                ->where(function ($builder) use ($needles): void {
                    foreach ($needles as $needle) {
                        $builder->orWhereRaw(
                            "regexp_replace(coalesce(phone, ''), '\\D', '', 'g') = ?",
                            [$needle],
                        )->orWhereRaw(
                            "regexp_replace(coalesce(mobile, ''), '\\D', '', 'g') = ?",
                            [$needle],
                        );
                    }
                })
                ->limit(10)
                ->get();
        }

        $candidates = $query->limit(200)->get();

        return $candidates
            ->filter(function (Customer $customer) use ($needles): bool {
                $phones = array_filter([
                    self::normalizePhone($customer->phone),
                    self::normalizePhone($customer->mobile),
                ]);

                return array_intersect($phones, $needles) !== [];
            })
            ->values()
            ->take(10);
    }
}
