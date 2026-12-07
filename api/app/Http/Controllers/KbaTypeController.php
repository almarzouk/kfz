<?php

namespace App\Http\Controllers;

use App\Domain\Vehicles\Support\KbaLookup;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class KbaTypeController extends Controller
{
    public function lookup(Request $request, KbaLookup $kbaLookup): JsonResponse
    {
        $this->authorize('vehicles.view');

        $validated = $request->validate([
            'hsn' => ['required', 'string', 'max:4'],
            'tsn' => ['nullable', 'string', 'max:3'],
        ]);

        $result = $kbaLookup->lookup($validated['hsn'], $validated['tsn'] ?? null);

        if ($result === null) {
            return response()->json([
                'data' => null,
                'meta' => ['found' => false],
            ]);
        }

        return response()->json([
            'data' => $result,
            'meta' => ['found' => true],
        ]);
    }
}
