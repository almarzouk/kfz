<?php

namespace App\Domain\Platform\Features;

use App\Models\Company;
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

    public static function forgetAll(): void
    {
        Cache::flush();
    }
}
