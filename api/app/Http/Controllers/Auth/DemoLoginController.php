<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * One-click login for the public showcase: signs the visitor in as the
 * read-only demo user (kfz_demo.readonly.email) without a password.
 *
 * Off unless KFZ_DEMO_LOGIN_ENABLED=true. It only ever logs in an account with
 * users.is_demo = true, so every write stays blocked by the demo guard
 * (App\Support\Demo\DemoMode). The route is rate limited per IP.
 */
class DemoLoginController extends Controller
{
    public function show(): JsonResponse
    {
        $enabled = $this->demoUser() !== null;

        return response()->json([
            'enabled' => $enabled,
            'accounts' => $enabled ? [['key' => 'werkstatt', 'role' => 'owner']] : [],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $this->demoUser();

        if ($user === null) {
            abort(404);
        }

        Auth::login($user);

        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        $user->forceFill(['last_login_at' => now()])->save();

        return response()->json([
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'is_demo' => true,
            ],
        ]);
    }

    private function demoUser(): ?User
    {
        if (! config('kfz_demo.one_click_login')) {
            return null;
        }

        $email = config('kfz_demo.readonly.email');

        if (! is_string($email) || $email === '') {
            return null;
        }

        /** @var User|null $user */
        $user = User::query()->where('email', $email)->where('is_demo', true)->first();

        if ($user === null || $user->isDisabled() || $user->company === null || $user->company->isSuspended()) {
            return null;
        }

        return $user;
    }
}
