<?php

namespace App\Http\Controllers;

use App\Domain\Crm\CustomerTimelineQuery;
use App\Models\Customer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerTimelineController extends Controller
{
    public function show(Request $request, Customer $customer, CustomerTimelineQuery $timelineQuery): JsonResponse
    {
        $this->authorize('customers.view');

        $validated = $request->validate([
            'limit' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $items = $timelineQuery->forCustomer($customer, $validated['limit'] ?? 50);

        return response()->json([
            'data' => $items->all(),
        ]);
    }
}
