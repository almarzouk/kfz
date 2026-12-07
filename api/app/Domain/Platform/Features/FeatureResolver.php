<?php

namespace App\Domain\Platform\Features;

use App\Exceptions\FeatureDisabledException;
use App\Models\Company;
use App\Models\Plan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Laravel\Pennant\Feature;

final class FeatureResolver
{
    public function resolve(Company $company, string $feature): bool
    {
        $resolved = $this->resolveAll($company);

        return $resolved[$feature] ?? FeatureCatalog::defaultFor($feature);
    }

    /** @return array<string, bool> */
    public function resolveAll(Company $company): array
    {
        return Cache::remember(
            FeatureCache::keyFor($company),
            now()->addHour(),
            fn (): array => $this->resolveAllUncached($company),
        );
    }

    /** @return array<string, bool> */
    public function resolveAllUncached(Company $company): array
    {
        $company->loadMissing('plan');

        $resolved = [];

        foreach (FeatureCatalog::keys() as $feature) {
            $resolved[$feature] = $this->resolveLayered($company, $feature);
        }

        return $resolved;
    }

    /**
     * @return list<array{
     *     key: string,
     *     label: string,
     *     description: string,
     *     enabled: bool,
     *     source: string,
     *     plan_enabled: bool|null,
     *     required_plan: string|null,
     *     has_override: bool,
     *     locked: bool,
     *     can_toggle: bool
     * }>
     */
    public function inspectAll(Company $company): array
    {
        $company->loadMissing('plan');

        $inspected = [];

        foreach (FeatureCatalog::definitions() as $feature => $definition) {
            $killSwitched = $this->isKillSwitched($feature);
            $override = $this->tenantOverride($company, $feature);
            $planEnabled = $this->planEntitlement($company, $feature);
            $enabled = $this->resolveLayered($company, $feature);
            $planAllowsEnable = $planEnabled ?? FeatureCatalog::defaultFor($feature);

            $source = 'default';

            if ($killSwitched) {
                $source = 'kill_switch';
            } elseif ($override !== null) {
                $source = 'override';
            } elseif ($planEnabled !== null) {
                $source = 'plan';
            }

            $inspected[] = [
                'key' => $feature,
                'label' => $definition['label'],
                'description' => $definition['description'],
                'enabled' => $enabled,
                'source' => $source,
                'plan_enabled' => $planEnabled,
                'required_plan' => self::requiredPlan($feature),
                'has_override' => $override !== null,
                'locked' => $killSwitched,
                'can_toggle' => ! $killSwitched && ($enabled || $planAllowsEnable),
            ];
        }

        return $inspected;
    }

    public function setTenantOverride(Company $company, string $feature, ?bool $enabled): void
    {
        if (! in_array($feature, FeatureCatalog::keys(), true)) {
            throw new InvalidArgumentException("Unknown feature [{$feature}].");
        }

        if ($this->isKillSwitched($feature)) {
            throw new FeatureDisabledException($feature);
        }

        if ($enabled === true) {
            $planEnabled = $this->planEntitlement($company, $feature);
            $allowed = $planEnabled ?? FeatureCatalog::defaultFor($feature);

            if (! $allowed) {
                throw new FeatureDisabledException($feature);
            }

            Feature::for($company)->activate($feature);
        } elseif ($enabled === false) {
            Feature::for($company)->deactivate($feature);
        } else {
            Feature::for($company)->forget($feature);
        }

        FeatureCache::forget($company);
    }

    public static function requiredPlan(string $feature): ?string
    {
        foreach (['starter', 'professional', 'enterprise'] as $planKey) {
            if ((PlanFeatureMatrix::byPlanKey()[$planKey][$feature] ?? false) === true) {
                return $planKey;
            }
        }

        return null;
    }

    private function resolveLayered(Company $company, string $feature): bool
    {
        if ($this->isKillSwitched($feature)) {
            return false;
        }

        $override = $this->tenantOverride($company, $feature);

        if ($override !== null) {
            return $override;
        }

        $planValue = $this->planEntitlement($company, $feature);

        if ($planValue !== null) {
            return $planValue;
        }

        return FeatureCatalog::defaultFor($feature);
    }

    private function isKillSwitched(string $feature): bool
    {
        $stored = DB::table('features')
            ->where('name', FeatureCatalog::killSwitchName($feature))
            ->where('scope', Feature::serializeScope(null))
            ->value('value');

        if ($stored === null) {
            return false;
        }

        return $this->decodeStoredValue($stored) === true;
    }

    private function tenantOverride(Company $company, string $feature): ?bool
    {
        $stored = DB::table('features')
            ->where('name', $feature)
            ->where('scope', Feature::serializeScope($company))
            ->value('value');

        if ($stored === null) {
            return null;
        }

        return $this->decodeStoredValue($stored);
    }

    private function planEntitlement(Company $company, string $feature): ?bool
    {
        $plan = $company->plan;

        if (! $plan instanceof Plan) {
            return null;
        }

        $enabled = $plan->planFeatures()
            ->where('feature', $feature)
            ->value('enabled');

        if ($enabled === null) {
            return null;
        }

        return (bool) $enabled;
    }

    private function decodeStoredValue(mixed $stored): bool
    {
        if (is_string($stored)) {
            $decoded = json_decode($stored, true);

            if (json_last_error() === JSON_ERROR_NONE) {
                return (bool) $decoded;
            }
        }

        return (bool) $stored;
    }
}
