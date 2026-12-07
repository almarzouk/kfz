<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Billing\States\BillingDocumentStatus;
use App\Domain\Billing\States\BillingDocumentType;
use App\Domain\Platform\Billing\BillingStatus;
use App\Http\Controllers\Controller;
use App\Models\BillingDocument;
use App\Models\Company;
use App\Models\Plan;
use App\Models\User;
use App\Models\WorkOrder;
use App\Support\Platform\PlatformQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;

class OverviewController extends Controller
{
    private const SIGNUP_WEEKS = 12;

    public function __invoke(PlatformQuery $platform): JsonResponse
    {
        $now = now();
        $since = $now->copy()->subDays(30);

        $data = $platform->read(fn (): array => [
            'workshops' => $this->workshopCounts(),
            'users' => [
                'total' => User::withoutCompanyScope()->count(),
                'active' => User::withoutCompanyScope()
                    ->whereNull('disabled_at')
                    ->where('last_login_at', '>=', $since)
                    ->count(),
                'locked' => User::withoutCompanyScope()->whereNotNull('disabled_at')->count(),
            ],
            'work_orders_30d' => WorkOrder::withoutCompanyScope()->where('created_at', '>=', $since)->count(),
            'billed_revenue_30d_cents' => $this->billedRevenueSince($since),
            'signups_per_week' => $this->signupsPerWeek($now),
            'plan_distribution' => $this->planDistribution(),
        ]);

        return response()->json(['data' => $data + ['generated_at' => $now->toIso8601String()]]);
    }

    /** @return array<string, int> */
    private function workshopCounts(): array
    {
        $byStatus = Company::query()
            ->selectRaw('billing_status, count(*) as aggregate')
            ->groupBy('billing_status')
            ->pluck('aggregate', 'billing_status')
            ->map(fn (mixed $count): int => (int) $count);

        $suspended = Company::query()
            ->where(fn ($q) => $q->where('billing_status', BillingStatus::SUSPENDED)->orWhereNotNull('suspended_at'))
            ->count();

        return [
            'total' => (int) $byStatus->sum(),
            'active' => (int) ($byStatus[BillingStatus::ACTIVE] ?? 0),
            'trialing' => (int) ($byStatus[BillingStatus::TRIALING] ?? 0),
            'past_due' => (int) ($byStatus[BillingStatus::PAST_DUE] ?? 0),
            'cancelled' => (int) ($byStatus[BillingStatus::CANCELLED] ?? 0),
            'suspended' => $suspended,
        ];
    }

    /**
     * Gross total of finalized invoices (incl. subscription invoices) in the
     * window, minus credit notes. Summed in PHP: totals is a JSON column.
     */
    private function billedRevenueSince(Carbon $since): int
    {
        $sum = 0;

        BillingDocument::withoutCompanyScope()
            ->select(['id', 'type', 'totals'])
            ->whereIn('type', [
                BillingDocumentType::Invoice->value,
                BillingDocumentType::SubscriptionInvoice->value,
                BillingDocumentType::CreditNote->value,
            ])
            ->whereNotIn('status', [BillingDocumentStatus::Draft->value, BillingDocumentStatus::Cancelled->value])
            ->whereNotNull('finalized_at')
            ->where('finalized_at', '>=', $since)
            ->orderBy('id')
            ->chunk(500, function ($documents) use (&$sum): void {
                foreach ($documents as $document) {
                    $totals = $document->getAttribute('totals');
                    $gross = is_array($totals) ? (int) ($totals['gross_cents'] ?? 0) : 0;
                    $type = $document->getAttribute('type');
                    $isCredit = ($type instanceof BillingDocumentType ? $type->value : $type) === BillingDocumentType::CreditNote->value;
                    $sum += $isCredit ? -abs($gross) : $gross;
                }
            });

        return $sum;
    }

    /** @return list<array{week_start: string, count: int}> */
    private function signupsPerWeek(Carbon $now): array
    {
        $firstWeek = $now->copy()->startOfWeek()->subWeeks(self::SIGNUP_WEEKS - 1);

        $buckets = [];
        for ($i = 0; $i < self::SIGNUP_WEEKS; $i++) {
            $buckets[$firstWeek->copy()->addWeeks($i)->toDateString()] = 0;
        }

        Company::query()
            ->where('created_at', '>=', $firstWeek)
            ->pluck('created_at')
            ->each(function (mixed $createdAt) use (&$buckets): void {
                $key = Carbon::parse($createdAt)->startOfWeek()->toDateString();

                if (array_key_exists($key, $buckets)) {
                    $buckets[$key]++;
                }
            });

        $result = [];
        foreach ($buckets as $weekStart => $count) {
            $result[] = ['week_start' => $weekStart, 'count' => $count];
        }

        return $result;
    }

    /** @return list<array{plan_key: string|null, plan_name: string, count: int}> */
    private function planDistribution(): array
    {
        $counts = Company::query()
            ->selectRaw('plan_id, count(*) as aggregate')
            ->groupBy('plan_id')
            ->pluck('aggregate', 'plan_id');

        $result = [];

        foreach (Plan::query()->orderBy('sort')->get() as $plan) {
            $result[] = [
                'plan_key' => $plan->key,
                'plan_name' => $plan->name,
                'count' => (int) ($counts[$plan->id] ?? 0),
            ];
        }

        $withoutPlan = (int) ($counts[''] ?? 0);

        if ($withoutPlan > 0) {
            $result[] = ['plan_key' => null, 'plan_name' => 'Kein Tarif', 'count' => $withoutPlan];
        }

        return $result;
    }
}
