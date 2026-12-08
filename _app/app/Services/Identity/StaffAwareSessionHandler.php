<?php

declare(strict_types=1);

namespace App\Services\Identity;

use Illuminate\Session\DatabaseSessionHandler;
use Illuminate\Support\Facades\Auth;

/**
 * A session row names the staff account whenever one is signed in, also while the browser is on a shop page: closing a staff
 * account's sessions finds them by that column (ADR-0747).
 */
final class StaffAwareSessionHandler extends DatabaseSessionHandler
{
    #[\Override]
    protected function userId(): mixed
    {
        return Auth::guard(AuthGuards::STAFF)->id() ?? Auth::guard(AuthGuards::MEMBER)->id();
    }
}
