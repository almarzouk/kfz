<?php

namespace App\Http\Controllers\Portal;

use App\Domain\Portal\Actions\IssuePortalMagicLink;
use App\Domain\Portal\Support\PortalBrandingResolver;
use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\PortalAccount;
use App\Models\PortalToken;
use App\Support\Tenancy\CurrentTenant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

final class PortalAuthController extends Controller
{
    public function requestMagicLink(Request $request, IssuePortalMagicLink $issuePortalMagicLink): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'company_slug' => ['required', 'string'],
        ]);

        $company = Company::query()
            ->where('slug', $validated['company_slug'])
            ->firstOrFail();

        CurrentTenant::set($company->id, $company);
        CurrentTenant::applyDatabaseContext();

        try {
            $account = PortalAccount::query()
                ->whereRaw('lower(email) = ?', [strtolower($validated['email'])])
                ->first();

            if ($account === null) {
                throw ValidationException::withMessages([
                    'email' => ['Kein Portal-Konto für diese E-Mail-Adresse gefunden.'],
                ]);
            }

            $issuePortalMagicLink->forAccount($account, PortalToken::PURPOSE_LOGIN, sendEmail: true);

            return response()->json([
                'data' => [
                    'sent' => true,
                ],
            ]);
        } finally {
            CurrentTenant::clearDatabaseContext();
            CurrentTenant::forget();
        }
    }

    public function exchange(Request $request, PortalBrandingResolver $brandingResolver): JsonResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string', 'min:16'],
        ]);

        $token = $this->resolveToken($validated['token']);

        if ($token === null) {
            throw ValidationException::withMessages([
                'token' => ['Der Anmeldelink ist ungültig oder abgelaufen.'],
            ]);
        }

        $account = $token->portalAccount()->with('customer')->firstOrFail();
        $company = Company::query()->findOrFail($token->company_id);

        Auth::guard('portal')->login($account);
        $token->update(['consumed_at' => now()]);
        $account->update(['last_login_at' => now()]);

        return response()->json([
            'data' => [
                'account' => [
                    'id' => $account->id,
                    'email' => $account->email,
                    'name' => $account->name,
                    'customer_id' => $account->customer_id,
                ],
                'company' => [
                    'id' => $company->id,
                    'name' => $company->name,
                    'slug' => $company->slug,
                ],
                'branding' => $brandingResolver->forCompany($company),
            ],
        ]);
    }

    public function session(Request $request, PortalBrandingResolver $brandingResolver): JsonResponse
    {
        /** @var PortalAccount $account */
        $account = $request->user('portal');
        $company = Company::query()->findOrFail($account->company_id);

        return response()->json([
            'data' => [
                'authenticated' => true,
                'account' => [
                    'id' => $account->id,
                    'email' => $account->email,
                    'name' => $account->name,
                    'customer_id' => $account->customer_id,
                ],
                'company' => [
                    'id' => $company->id,
                    'name' => $company->name,
                    'slug' => $company->slug,
                ],
                'branding' => $brandingResolver->forCompany($company),
            ],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        Auth::guard('portal')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['data' => ['logged_out' => true]]);
    }

    private function resolveToken(string $plainToken): ?PortalToken
    {
        $hashed = hash('sha256', $plainToken);

        $token = PortalToken::query()
            ->withoutGlobalScopes()
            ->with('portalAccount')
            ->where('token', $hashed)
            ->first();

        if ($token === null || ! $token->isValid()) {
            return null;
        }

        CurrentTenant::set($token->company_id);
        CurrentTenant::applyDatabaseContext();

        return $token;
    }
}
