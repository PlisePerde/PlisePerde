<?php

declare(strict_types=1);

namespace App\Services\Identity;

use Illuminate\Support\Facades\Auth;

/**
 * Signs one of the two sign-ins out (ADR-0747). While the other one is open the session lives on under a new id; otherwise
 * everything in it is thrown away, as a sign-out always did.
 */
final class PanelSignOut
{
    public function handle(string $guard): void
    {
        $other = $guard === AuthGuards::STAFF ? AuthGuards::MEMBER : AuthGuards::STAFF;

        Auth::guard($guard)->logout();

        if (Auth::guard($other)->check()) {
            session()->forget('password_hash_'.$guard);
            session()->regenerate(true);
        } else {
            session()->invalidate();
        }

        session()->regenerateToken();
    }
}
