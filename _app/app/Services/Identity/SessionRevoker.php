<?php

declare(strict_types=1);

namespace App\Services\Identity;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Closes an account's sessions in the database session table (MUS-66, MUS-67) and drops the "remember me" token, so a remembered
 * browser cannot sign itself in again.
 */
final readonly class SessionRevoker
{
    /**
     * Closes one session of the account; a session of anyone else is never touched. The "remember me" token is renewed too, so
     * that browser cannot return by itself; other remembered browsers have to sign in again once their session ends.
     */
    public function revokeOne(User $user, string $sessionId): bool
    {
        $closed = DB::table('sessions')->where('user_id', $user->getKey())->where('id', $sessionId)->delete() > 0;

        if ($closed) {
            $user->setRememberToken(Str::random(60));
            $user->saveQuietly();
        }

        return $closed;
    }

    /**
     * @return int sessions closed
     */
    public function revokeAll(User $user, ?string $exceptSessionId = null): int
    {
        $closed = DB::table('sessions')->where('user_id', $user->getKey())
            ->when($exceptSessionId !== null, static fn ($query) => $query->where('id', '!=', $exceptSessionId))
            ->delete();

        // Always: otherwise a remembered browser would sign itself in again with the old token.
        $user->setRememberToken(Str::random(60));
        $user->saveQuietly();

        return $closed;
    }
}
