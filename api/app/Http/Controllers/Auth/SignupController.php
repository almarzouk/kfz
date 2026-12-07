<?php

namespace App\Http\Controllers\Auth;

use App\Domain\Platform\Actions\ProvisionTenant;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\SignupRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class SignupController extends Controller
{
    public function __construct(
        private ProvisionTenant $provisionTenant,
    ) {}

    public function store(SignupRequest $request): JsonResponse
    {
        $idempotencyKey = $request->header('Idempotency-Key')
            ?? $request->input('idempotency_key');

        $result = $this->provisionTenant->execute(
            companyName: $request->string('company_name')->toString(),
            ownerName: $request->string('name')->toString(),
            email: $request->string('email')->toString(),
            password: $request->string('password')->toString(),
            idempotencyKey: is_string($idempotencyKey) && $idempotencyKey !== '' ? $idempotencyKey : null,
        );

        /** @var User $user */
        $user = $result['user'];
        Auth::login($user);

        $user->loadMissing('company');
        $company = $user->company;
        assert($company !== null);

        return response()->json([
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'company' => [
                    'id' => $company->id,
                    'name' => $company->name,
                    'slug' => $company->slug,
                ],
            ],
        ], 201);
    }
}
