<?php

namespace App\Http\Controllers\Demo;

use App\Domain\Platform\Features\FeatureCatalog;
use App\Domain\Platform\Features\PlanFeatureMatrix;
use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Simulated SaaS checkout for the read-only demo login (EnsureDemoUser).
 *
 * The demo card form validates entirely in the browser; this endpoint only
 * ever receives the plan key. Anything that looks like card data is refused
 * with 422 — and the body is never logged, echoed or persisted.
 */
class DemoCheckoutController extends Controller
{
    /** Only these keys may be sent to the checkout endpoint. */
    private const ALLOWED_KEYS = ['plan', 'cycle'];

    /** Key fragments that indicate card data (compared after stripping non-letters). */
    private const CARD_KEY_FRAGMENTS = [
        'card', 'number', 'cvc', 'cvv', 'cvn', 'csc', 'exp', 'holder', 'securitycode', 'ccnum', 'iban',
    ];

    public function plans(Request $request): JsonResponse
    {
        $this->authorize('billing_saas.manage');

        /** @var User $user */
        $user = $request->user();
        $user->loadMissing('company.plan');

        return response()->json([
            'data' => [
                'current_plan' => $user->company?->plan?->key,
                'plans' => $this->publicPlans()->map(fn (Plan $plan): array => $this->planPayload($plan))->values()->all(),
            ],
        ]);
    }

    public function checkout(Request $request): JsonResponse
    {
        $this->authorize('billing_saas.manage');

        $input = $request->all();

        if ($this->containsCardData($input)) {
            return $this->unprocessable('card', 'Kartendaten werden im Demo-Modus nicht übertragen.');
        }

        $unknown = array_diff(array_map('strval', array_keys($input)), self::ALLOWED_KEYS);

        if ($unknown !== []) {
            return $this->unprocessable('body', 'Nur der Tarif darf übertragen werden.');
        }

        $planKey = $input['plan'] ?? null;
        $cycle = $input['cycle'] ?? 'monthly';

        if (! is_string($cycle) || ! in_array($cycle, ['monthly', 'yearly'], true)) {
            return $this->unprocessable('cycle', 'Ungültiger Abrechnungszeitraum.');
        }

        $plan = is_string($planKey) ? $this->publicPlans()->firstWhere('key', $planKey) : null;

        if ($plan === null) {
            return $this->unprocessable('plan', 'Diesen Tarif gibt es nicht.');
        }

        return response()->json([
            'data' => [
                'demo' => true,
                'message' => "Tarif {$plan->name} – Demo aktiviert",
                'cycle' => $cycle,
                'plan' => $this->planPayload($plan),
            ],
        ]);
    }

    /** @return Collection<int, Plan> */
    private function publicPlans(): Collection
    {
        $query = Plan::query()->where('is_public', true)->orderBy('sort');

        return ($query->exists() ? $query : Plan::query()->orderBy('sort'))->get();
    }

    /** @return array<string, mixed> */
    private function planPayload(Plan $plan): array
    {
        $catalog = FeatureCatalog::definitions();
        $enabled = PlanFeatureMatrix::byPlanKey()[$plan->key] ?? [];

        $features = [];

        foreach ($enabled as $feature => $on) {
            if ($on && isset($catalog[$feature])) {
                $features[] = [
                    'key' => $feature,
                    'label' => $catalog[$feature]['label'],
                    'description' => $catalog[$feature]['description'],
                ];
            }
        }

        return [
            'key' => $plan->key,
            'name' => $plan->name,
            'price_monthly_cents' => $plan->price_monthly_cents,
            'price_yearly_cents' => $plan->price_yearly_cents,
            'limits' => $plan->limits,
            'features' => $features,
        ];
    }

    private function containsCardData(mixed $value, int $depth = 0): bool
    {
        if ($depth > 8) {
            return true;
        }

        if (is_array($value)) {
            foreach ($value as $key => $child) {
                $normalized = preg_replace('/[^a-z]/', '', strtolower((string) $key)) ?? '';

                if ($normalized === 'pan') {
                    return true;
                }

                foreach (self::CARD_KEY_FRAGMENTS as $fragment) {
                    if (str_contains($normalized, $fragment)) {
                        return true;
                    }
                }

                if ($this->containsCardData($child, $depth + 1)) {
                    return true;
                }
            }

            return false;
        }

        if (is_string($value) || is_int($value)) {
            // 12–19 digits, optionally grouped by spaces or dashes: a PAN.
            return preg_match('/^\d{12,19}$/', (string) preg_replace('/[\s-]/', '', (string) $value)) === 1;
        }

        return false;
    }

    private function unprocessable(string $field, string $message): JsonResponse
    {
        return response()->json([
            'message' => $message,
            'errors' => [$field => [$message]],
        ], 422);
    }
}
