<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PlatformAdmin;
use App\Support\Audit\AuditLogger;
use App\Support\Auth\LoginRateLimiter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AdminAuthController extends Controller
{
    private const RATE_LIMIT_PREFIX = 'platform:';

    public function __construct(private LoginRateLimiter $rateLimiter) {}

    public function login(Request $request, AuditLogger $audit): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        $email = mb_strtolower($validated['email']);
        $limiterKey = self::RATE_LIMIT_PREFIX.$email;

        if ($this->rateLimiter->tooManyAttempts($limiterKey)) {
            throw ValidationException::withMessages([
                'email' => ['Zu viele Anmeldeversuche. Bitte später erneut versuchen.'],
            ])->status(429);
        }

        $guard = Auth::guard('platform');

        if (! $guard->attempt(['email' => $email, 'password' => $validated['password']])) {
            $this->rateLimiter->hit($limiterKey);

            throw ValidationException::withMessages([
                'email' => ['E-Mail oder Passwort ist falsch.'],
            ]);
        }

        $this->rateLimiter->clear($limiterKey);

        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        /** @var PlatformAdmin $admin */
        $admin = $guard->user();
        $admin->forceFill(['last_login_at' => now()])->save();

        Auth::shouldUse('platform');
        $audit->log('platform.admin.login', $admin);

        return response()->json(['data' => $this->payload($admin)]);
    }

    public function logout(Request $request): JsonResponse
    {
        Auth::guard('platform')->logout();

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return response()->json(['message' => 'Abgemeldet']);
    }

    public function me(Request $request): JsonResponse
    {
        /** @var PlatformAdmin $admin */
        $admin = $request->user('platform');

        return response()->json(['data' => $this->payload($admin)]);
    }

    /** @return array<string, mixed> */
    private function payload(PlatformAdmin $admin): array
    {
        return [
            'id' => $admin->id,
            'name' => $admin->name,
            'email' => $admin->email,
            'is_demo' => (bool) $admin->is_demo,
            'last_login_at' => $admin->last_login_at?->toIso8601String(),
        ];
    }
}
