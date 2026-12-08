<?php

declare(strict_types=1);

namespace App\Services\Identity;

use Illuminate\Auth\SessionGuard;
use Illuminate\Support\Facades\Auth;

/**
 * Closing the other devices rehashes the password; the "authenticate session" middleware then ends every session whose stored
 * hash is the old one. A Livewire request may not run that middleware's write step, so the session that asked keeps itself
 * alive by storing the new hash here (TD-039).
 */
final readonly class CurrentSessionHash
{
    public function refresh(): void
    {
        $user = auth()->user();

        if ($user === null) {
            return;
        }

        // The same account may be signed in to both panels (ADR-0747); each keeps its own copy of the password hash.
        foreach ([AuthGuards::STAFF, AuthGuards::MEMBER] as $name) {
            $guard = Auth::guard($name);

            if ($guard instanceof SessionGuard && $guard->id() === $user->getAuthIdentifier()) {
                session()->put('password_hash_'.$name, $guard->hashPasswordForCookie($user->getAuthPassword()));
            }
        }
    }
}
