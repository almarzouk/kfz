<?php

namespace App\Http\Controllers;

use App\Domain\Dashboard\DashboardQuery;
use App\Models\Company;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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
}
