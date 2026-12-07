<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;

class DevAutomationProbeController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return response()->json(['data' => ['ok' => true]]);
    }
}
