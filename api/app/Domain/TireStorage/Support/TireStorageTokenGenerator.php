<?php

namespace App\Domain\TireStorage\Support;

use Illuminate\Support\Str;

final class TireStorageTokenGenerator
{
    public function generate(): string
    {
        return Str::lower(Str::random(22));
    }
}
