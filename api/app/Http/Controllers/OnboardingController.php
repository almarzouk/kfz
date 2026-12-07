<?php

namespace App\Http\Controllers;

use App\Domain\Platform\Billing\UsageLimitService;
use App\Http\Requests\Onboarding\UpdateOnboardingRequest;
use App\Models\Company;
use App\Models\User;
use App\Models\UserInvitation;
use App\Support\Platform\OnboardingChecklist;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class OnboardingController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $company = $this->companyFor($request);

        return response()->json([
            'data' => OnboardingChecklist::detailForCompany($company),
        ]);
    }

    public function update(UpdateOnboardingRequest $request): JsonResponse
    {
        $company = $this->companyFor($request);
        /** @var User $user */
        $user = $request->user();

        $payload = $request->validated();

        if (isset($payload['invite_team']) && is_array($payload['invite_team'])) {
            $emails = $payload['invite_team']['emails'] ?? [];
            $payload['invite_team'] = $this->processInvites(
                $company,
                $user,
                $payload['invite_team'],
                $emails,
            );
        }

        return response()->json([
            'data' => OnboardingChecklist::applyUpdate($company, $payload),
        ]);
    }

    private function companyFor(Request $request): Company
    {
        /** @var User $user */
        $user = $request->user();
        $user->loadMissing('company');
        $company = $user->company;
        assert($company !== null);

        return $company;
    }

    /**
     * @param  array<string, mixed>  $inviteTeam
     * @return array<string, mixed>
     */
    private function processInvites(
        Company $company,
        User $inviter,
        array $inviteTeam,
        mixed $rawEmails,
    ): array {
        if (! empty($inviteTeam['skipped'])) {
            return $inviteTeam;
        }

        $emails = is_array($rawEmails)
            ? collect($rawEmails)->filter(fn ($email) => is_string($email) && $email !== '')->values()->all()
            : [];

        $usageLimits = app(UsageLimitService::class);
        $remaining = max(0, (int) (($usageLimits->limitsFor($company)['users'] ?? 0) - $usageLimits->activeUserCount($company)));

        $created = [];

        foreach ($emails as $email) {
            if ($remaining <= 0) {
                break;
            }
            if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                continue;
            }

            if (User::withoutCompanyScope()->where('email', $email)->exists()) {
                continue;
            }

            $token = Str::random(64);

            UserInvitation::query()->create([
                'company_id' => $company->id,
                'email' => $email,
                'name' => Str::before($email, '@'),
                'role' => 'mechanic',
                'token_hash' => hash('sha256', $token),
                'expires_at' => Carbon::now()->addDays(7),
                'invited_by' => $inviter->id,
            ]);

            $created[] = $email;
            $remaining--;
        }

        $inviteTeam['invited'] = count($created) > 0;
        $inviteTeam['emails'] = $created;

        return $inviteTeam;
    }
}
