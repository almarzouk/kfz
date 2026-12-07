<?php

namespace App\Domain\Portal\Actions;

use App\Mail\PortalMagicLinkMail;
use App\Models\Company;
use App\Models\Customer;
use App\Models\PortalAccount;
use App\Models\PortalToken;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class IssuePortalMagicLink
{
    public function __construct(private readonly EnsurePortalAccount $ensurePortalAccount) {}

    /**
     * @return array{token: string, url: string, expires_at: string}
     */
    public function execute(
        Customer $customer,
        string $purpose = PortalToken::PURPOSE_LOGIN,
        bool $sendEmail = true,
    ): array {
        if (! filled($customer->email)) {
            throw ValidationException::withMessages([
                'email' => ['Für das Kundenportal ist eine E-Mail-Adresse erforderlich.'],
            ]);
        }

        $account = $this->ensurePortalAccount->execute($customer);
        $plainToken = Str::random(48);
        $ttlMinutes = $purpose === PortalToken::PURPOSE_INVITE ? 60 * 24 : 15;

        PortalToken::query()
            ->where('portal_account_id', $account->id)
            ->where('purpose', $purpose)
            ->whereNull('consumed_at')
            ->update(['consumed_at' => now()]);

        $record = PortalToken::query()->create([
            'company_id' => $account->company_id,
            'portal_account_id' => $account->id,
            'token' => hash('sha256', $plainToken),
            'purpose' => $purpose,
            'expires_at' => now()->addMinutes($ttlMinutes),
        ]);

        $company = Company::query()->findOrFail($account->company_id);
        $frontend = rtrim((string) config('app.frontend_url', config('app.url', 'http://localhost:3000')), '/');
        $url = $frontend.'/portal/auth/verify?token='.$plainToken;

        if ($sendEmail) {
            Mail::to($account->email)->send(new PortalMagicLinkMail($company, $url, $purpose));
        }

        if ($purpose === PortalToken::PURPOSE_INVITE) {
            $customer->update(['portal_invited_at' => now()]);
        }

        return [
            'token' => $plainToken,
            'url' => $url,
            'expires_at' => $record->expires_at->toIso8601String(),
        ];
    }

    public function forAccount(PortalAccount $account, string $purpose = PortalToken::PURPOSE_LOGIN, bool $sendEmail = true): array
    {
        $customer = $account->customer()->firstOrFail();

        return $this->execute($customer, $purpose, $sendEmail);
    }
}
