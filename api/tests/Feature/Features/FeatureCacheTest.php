<?php

use App\Domain\Platform\Features\FeatureCache;
use App\Models\Company;
use Illuminate\Support\Facades\Cache;

it('forgets every company feature cache without flushing unrelated keys', function () {
    $companies = Company::factory()->count(2)->create();

    foreach ($companies as $company) {
        Cache::put(FeatureCache::keyFor($company), ['x' => true]);
    }
    Cache::put('unrelated.key', 'keep');

    FeatureCache::forgetAll();

    foreach ($companies as $company) {
        expect(Cache::has(FeatureCache::keyFor($company)))->toBeFalse();
    }
    expect(Cache::get('unrelated.key'))->toBe('keep');
});
