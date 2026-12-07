<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SessionController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $user->loadMissing('company');
        $company = $user->company;
        assert($company !== null);

        return response()->json([
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'is_demo' => (bool) $user->is_demo,
                'company' => [
                    'id' => $company->id,
                    'name' => $company->name,
                ],
            ],
        ]);
    }
}
