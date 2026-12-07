<?php

namespace App\Domain\Crm\Support;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

final class CustomerSearch
{
    /**
     * @param  Builder<Customer>  $query
     * @return Builder<Customer>
     */
    public function apply(Builder $query, ?string $term): Builder
    {
        if ($term === null || trim($term) === '') {
            return $query;
        }

        $term = trim($term);
        $like = '%'.addcslashes($term, '%_\\').'%';

        if (DB::connection()->getDriverName() === 'pgsql') {
            return $query->where(function (Builder $builder) use ($like): void {
                $builder
                    ->whereRaw(
                        "coalesce(first_name, '') || ' ' || coalesce(last_name, '') || ' ' || coalesce(company_name, '') ILIKE ?",
                        [$like],
                    )
                    ->orWhere('email', 'ILIKE', $like)
                    ->orWhere('phone', 'ILIKE', $like)
                    ->orWhere('mobile', 'ILIKE', $like);
            });
        }

        return $query->where(function (Builder $builder) use ($like): void {
            $builder
                ->whereRaw(
                    "coalesce(first_name, '') || ' ' || coalesce(last_name, '') || ' ' || coalesce(company_name, '') LIKE ?",
                    [$like],
                )
                ->orWhere('email', 'like', $like)
                ->orWhere('phone', 'like', $like)
                ->orWhere('mobile', 'like', $like);
        });
    }
}
