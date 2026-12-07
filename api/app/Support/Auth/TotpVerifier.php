<?php

namespace App\Support\Auth;

use App\Models\User;
use PragmaRX\Google2FA\Google2FA;

final class TotpVerifier
{
    public function __construct(private Google2FA $google2fa) {}

    public function verify(User $user, ?string $code): bool
    {
        if (! $user->hasTotpEnabled()) {
            return true;
        }

        if ($code === null || $code === '') {
            return false;
        }

        if ($user->totp_secret === null) {
            return false;
        }

        return (bool) $this->google2fa->verifyKey($user->totp_secret, $code);
    }
}
