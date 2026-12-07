<?php

namespace App\Http\Controllers;

use App\Models\TenantProbe;
use Illuminate\Http\JsonResponse;

class TenantProbeController extends Controller
{
    public function show(TenantProbe $tenantProbe): JsonResponse
    {
        return response()->json([
            'data' => [
                'id' => $tenantProbe->id,
                'label' => $tenantProbe->label,
                'company_id' => $tenantProbe->company_id,
            ],
        ]);
    }
}
