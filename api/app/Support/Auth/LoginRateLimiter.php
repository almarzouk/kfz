<?php

namespace App\Support\Auth;

use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class LoginRateLimiter
{
    private const MAX_ATTEMPTS = 10;

    private const DECAY_SECONDS = 900;

    public function key(string $email): string
    {
        return 'login:'.Str::lower($email);
    }

    public function ensureNotLocked(string $email): void
    {
        if (app()->environment('local')) {
            return;
        }

        if ($this->tooManyAttempts($email)) {
            throw ValidationException::withMessages([
                'email' => ['Too many login attempts. Please try again later.'],
            ])->status(429);
        }
    }

    public function hit(string $email): void
    {
        RateLimiter::hit($this->key($email), self::DECAY_SECONDS);
    }

    public function clear(string $email): void
    {
        RateLimiter::clear($this->key($email));
    }

    public function tooManyAttempts(string $email): bool
    {
        return RateLimiter::tooManyAttempts($this->key($email), self::MAX_ATTEMPTS);
    }
}
