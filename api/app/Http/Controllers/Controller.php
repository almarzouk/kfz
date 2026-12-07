<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;

abstract class Controller
{
    use AuthorizesRequests;

    /**
     * The authenticated workshop staff member.
     *
     * Staff routes authenticate through Sanctum's "web" guard, so the user is
     * always a User there. Portal accounts use a separate guard and never
     * reach staff controllers; reject them explicitly instead of passing a
     * PortalAccount into staff actions.
     */
    protected function staffUser(Request $request): User
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(401);
        }

        return $user;
    }
}
