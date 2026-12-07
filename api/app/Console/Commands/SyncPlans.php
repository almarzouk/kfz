<?php

namespace App\Console\Commands;

use App\Domain\Platform\Features\FeatureCache;
use App\Domain\Platform\Features\FeatureCatalog;
use App\Domain\Platform\Features\PlanFeatureMatrix;
use App\Models\Plan;
use App\Models\PlanFeature;
use Illuminate\Console\Command;

class SyncPlans extends Command
{
    protected $signature = 'plans:sync';

    protected $description = 'Sync SaaS plans and plan_features matrix (idempotent)';

    public function handle(): int
    {
        foreach (PlanFeatureMatrix::planDefinitions() as $definition) {
            $limits = PlanFeatureMatrix::limitsByPlanKey()[$definition['key']];
            $priceIds = config('billing.price_ids.'.$definition['key'], []);

            $plan = Plan::query()->updateOrCreate(
                ['key' => $definition['key']],
                [
                    'name' => $definition['name'],
                    'price_monthly_cents' => $definition['price_monthly_cents'],
                    'price_yearly_cents' => $definition['price_yearly_cents'],
                    'limits' => $limits,
                    'stripe_price_monthly' => is_array($priceIds) ? ($priceIds['monthly'] ?? null) : null,
                    'stripe_price_yearly' => is_array($priceIds) ? ($priceIds['yearly'] ?? null) : null,
                    'is_public' => true,
                    'sort' => $definition['sort'],
                ],
            );

            foreach (FeatureCatalog::keys() as $feature) {
                $enabled = PlanFeatureMatrix::byPlanKey()[$definition['key']][$feature] ?? false;

                PlanFeature::query()->updateOrCreate(
                    ['plan_id' => $plan->id, 'feature' => $feature],
                    ['enabled' => $enabled],
                );
            }
        }

        FeatureCache::forgetAll();

        $this->info('Plans and plan_features synced.');

        return self::SUCCESS;
    }
}
