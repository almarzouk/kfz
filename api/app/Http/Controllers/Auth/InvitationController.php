<?php

namespace App\Http\Controllers\Auth;

use App\Domain\Platform\Billing\UsageLimitService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\AcceptInvitationRequest;
use App\Models\User;
use App\Models\UserInvitation;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class InvitationController extends Controller
{
    public function show(string $token): JsonResponse
    {
        $invitation = $this->findValidInvitation($token);
        $company = $invitation->company;
        assert($company !== null);

        return response()->json([
            'data' => [
                'email' => $invitation->email,
                'name' => $invitation->name,
                'company' => [
                    'name' => $company->name,
                ],
                'expires_at' => Carbon::parse($invitation->getAttribute('expires_at'))->toIso8601String(),
            ],
        ]);
    }

    public function accept(AcceptInvitationRequest $request, string $token): JsonResponse
    {
        $invitation = $this->findValidInvitation($token);
        $company = $invitation->company;
        assert($company !== null);

        app(UsageLimitService::class)->assertCanInviteUser($company);

        $user = User::query()->create([
            'company_id' => $invitation->company_id,
            'name' => $request->string('name')->toString() ?: $invitation->name,
            'email' => $invitation->email,
            'password' => $request->string('password')->toString(),
            'invited_at' => $invitation->created_at,
            'joined_at' => now(),
        ]);

        $invitation->forceFill(['accepted_at' => now()])->save();

        Auth::login($user);

        return response()->json([
            'data' => [
                'id' => $user->id,
                'email' => $user->email,
                'name' => $user->name,
            ],
        ], 201);
    }

    private function findValidInvitation(string $token): UserInvitation
    {
        $invitation = UserInvitation::query()
            ->with('company')
            ->where('token_hash', hash('sha256', $token))
            ->first();

        if ($invitation === null || $invitation->isAccepted() || $invitation->isExpired()) {
            throw ValidationException::withMessages([
                'token' => ['This invitation is invalid or has expired.'],
            ])->status(404);
        }

        return $invitation;
    }
}
