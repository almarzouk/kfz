<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use App\Support\Auth\LoginRateLimiter;
use App\Support\Auth\TotpVerifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    public function __construct(
        private LoginRateLimiter $rateLimiter,
        private TotpVerifier $totpVerifier,
    ) {}

    public function store(LoginRequest $request): JsonResponse
    {
        $email = $request->string('email')->toString();
        $this->rateLimiter->ensureNotLocked($email);

        /** @var User|null $user */
        $user = User::query()->where('email', $email)->first();

        if ($user === null || $user->isDisabled() || ! Auth::validate([
            'email' => $email,
            'password' => $request->string('password')->toString(),
        ])) {
            $this->rateLimiter->hit($email);

            throw ValidationException::withMessages([
                'email' => ['These credentials do not match our records.'],
            ]);
        }

        if ($user->company === null || $user->company->isSuspended()) {
            throw ValidationException::withMessages([
                'email' => ['This account is temporarily unavailable.'],
            ])->status(423);
        }

        if (! $this->totpVerifier->verify($user, $request->input('totp_code'))) {
            $this->rateLimiter->hit($email);

            throw ValidationException::withMessages([
                'totp_code' => ['The two-factor authentication code is invalid.'],
            ]);
        }

        $this->rateLimiter->clear($email);
        Auth::login($user, $request->boolean('remember'));
        $user->forceFill(['last_login_at' => now()])->save();

        return response()->json([
            'data' => $this->userPayload($user),
        ]);
    }

    public function destroy(Request $request): JsonResponse
    {
        Auth::guard('web')->logout();

        if ($request->hasSession()) {
            $request->session()->flush();
            $request->session()->regenerate(true);
        }

        return response()->json(['message' => 'Logged out']);
    }

    /** @return array<string, mixed> */
    private function userPayload(User $user): array
    {
        $user->loadMissing('company');
        $company = $user->company;
        assert($company !== null);

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'is_demo' => (bool) $user->is_demo,
            'company' => [
                'id' => $company->id,
                'name' => $company->name,
                'slug' => $company->slug,
            ],
        ];
    }
}
