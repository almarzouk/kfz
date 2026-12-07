<?php

namespace App\Support\Audit;

use App\Models\PlatformAdmin;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

final class AuditContext
{
    public function actorType(): string
    {
        $actor = $this->actor();

        if ($actor instanceof User) {
            return 'user';
        }

        if ($actor instanceof PlatformAdmin) {
            return 'platform_admin';
        }

        return 'system';
    }

    public function actorId(): ?string
    {
        $actor = $this->actor();

        return $actor !== null ? (string) $actor->getKey() : null;
    }

    /** Workshop user / portal account of the request, else a platform admin. */
    private function actor(): ?Model
    {
        $user = Auth::user();

        if ($user instanceof Model) {
            return $user;
        }

        $admin = Auth::guard('platform')->user();

        return $admin instanceof PlatformAdmin ? $admin : null;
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
