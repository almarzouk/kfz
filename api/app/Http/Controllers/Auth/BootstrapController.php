<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Controllers\MeController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BootstrapController extends Controller
{
    public function __invoke(Request $request, MeController $meController): JsonResponse
    {
        if ($request->user() === null) {
            return response()->json([
                'data' => [
                    'authenticated' => false,
                ],
            ]);
        }

        /** @var JsonResponse $meResponse */
        $meResponse = $meController($request);
        $payload = $meResponse->getData(true);
        assert(is_array($payload) && isset($payload['data']) && is_array($payload['data']));

        return response()->json([
            'data' => array_merge(
                ['authenticated' => true],
                $payload['data'],
            ),
        ]);
    }
}
