<?php

namespace App\Domain\People\Support;

use Illuminate\Support\Str;

final class BadgeTokenGenerator
{
    public function generate(): string
    {
        return Str::random(22);
    }

    public function resolveUrl(string $token): string
    {
        $base = rtrim((string) config('app.frontend_url', 'http://localhost:3000'), '/');

        return "{$base}/q/{$token}";
    }
}
