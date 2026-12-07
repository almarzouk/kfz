<?php

namespace App\Models\Concerns;

use App\Support\Observability\DegradedPath;
use App\Support\Tenancy\CurrentTenant;
use App\Support\Tenancy\Exceptions\TenantContextMissing;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** @phpstan-require-extends Model */
trait BelongsToCompany
{
    protected static function bootBelongsToCompany(): void
    {
        static::addGlobalScope('company', function (Builder $query): void {
            if (! CurrentTenant::checkSet()) {
                DegradedPath::once(function () use ($query): void {
                    DegradedPath::record([
                        'event' => 'tenancy.scope_unscoped',
                        'entity_type' => $query->getModel()::class,
                        'entity_id' => 'scope',
                        'reason' => 'no_tenant_context',
                    ]);
                });

                return;
            }

            $query->where(
                $query->getModel()->getTable().'.company_id',
                CurrentTenant::id(),
            );
        });

        static::creating(function (Model $model): void {
            if ($model->getAttribute('company_id') !== null) {
                return;
            }

            $model->setAttribute(
                'company_id',
                CurrentTenant::checkSet()
                    ? CurrentTenant::id()
                    : throw TenantContextMissing::forModel($model::class),
            );
        });
    }

    /** @return Builder<static> */
    public static function withoutCompanyScope(): Builder
    {
        /** @var Builder<static> $query */
        $query = static::withoutGlobalScope('company');

        return $query;
    }
}
