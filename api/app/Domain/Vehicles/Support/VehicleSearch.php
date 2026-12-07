<?php

namespace App\Domain\Vehicles\Support;

use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

final class VehicleSearch
{
    /**
     * @param  Builder<Vehicle>  $query
     * @return Builder<Vehicle>
     */
    public function apply(Builder $query, ?string $term): Builder
    {
        if ($term === null || trim($term) === '') {
            return $query;
        }

        $like = '%'.addcslashes(trim($term), '%_\\').'%';
        $operator = DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';

        return $query->where(function (Builder $builder) use ($like, $operator): void {
            $builder
                ->where('plate', $operator, $like)
                ->orWhere('vin', $operator, $like)
                ->orWhere('brand', $operator, $like)
                ->orWhere('model', $operator, $like);
        });
    }
}
