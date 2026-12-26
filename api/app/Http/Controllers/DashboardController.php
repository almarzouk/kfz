<?php

namespace App\Http\Controllers;

use App\Domain\Dashboard\DashboardQuery;
use App\Domain\Dashboard\DashboardSeriesQuery;
use App\Models\Company;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DashboardController extends Controller
{
    public function show(Request $request, DashboardQuery $dashboardQuery): JsonResponse
    {
        $this->authorize('dashboard.view');

        $user = $request->user();
        abort_if($user === null, 401);

        $company = Company::query()->findOrFail($user->company_id);

        return response()->json([
            'data' => $dashboardQuery->forCompany($company),
        ]);
    }

    /** Chart data for a fixed range (7 or 30 days, 90 days, 12 months). Payments only for roles that may see receivables. */
    public function series(Request $request, DashboardSeriesQuery $seriesQuery): JsonResponse
    {
        $this->authorize('dashboard.view');

        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $validated = $request->validate([
            'range' => ['nullable', Rule::in(DashboardSeriesQuery::RANGES)],
        ]);

        $company = Company::query()->findOrFail($user->company_id);

        return response()->json([
            'data' => $seriesQuery->forCompany(
                $company,
                $validated['range'] ?? '30d',
                withMoney: $user->can('reports.view_receivables'),
            ),
        ]);
    }
}
