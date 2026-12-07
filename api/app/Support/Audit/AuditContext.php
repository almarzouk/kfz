<?php

namespace App\Support\Audit;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

final class AuditContext
{
    public function actorType(): string
    {
        $user = Auth::user();

        if ($user instanceof User) {
            return 'user';
        }

        return 'system';
    }

    public function actorId(): ?string
    {
        $user = Auth::user();

        return $user instanceof Model ? (string) $user->getKey() : null;
    }

    public function impersonatorId(): null
    {
        return null;
    }

    public function ip(): ?string
    {
        return request()->ip();
    }

    public function userAgent(): ?string
    {
        $agent = request()->userAgent();

        return is_string($agent) ? $agent : null;
    }
}
