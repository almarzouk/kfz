<?php

namespace App\Domain\Platform\Features;

use App\Models\Company;
use App\Support\Tenancy\CurrentTenant;
use Illuminate\Support\Facades\Cache;

final class FeatureCache
{
    public static function keyFor(Company $company): string
    {
        return "tenant.features.{$company->id}";
    }

    public static function forget(Company $company): void
    {
        Cache::forget(self::keyFor($company));
    }

    /**
     * Forgets the feature cache of every company. Deliberately not Cache::flush():
     * the cache store can be shared with other apps (and their sessions).
     */
    public static function forgetAll(): void
    {
        CurrentTenant::withoutRls(function (): void {
            Company::query()->select('id')->chunkById(500, function ($companies): void {
                foreach ($companies as $company) {
                    self::forget($company);
                }
            });
        });
    }
}
