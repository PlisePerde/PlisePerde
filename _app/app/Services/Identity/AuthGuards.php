<?php

declare(strict_types=1);

namespace App\Services\Identity;

/**
 * The two sign-ins of one browser (ADR-0747). Staff sign in to the admin panel, members to the shop and the member panel; one
 * account may hold both at once and neither sign-in or sign-out touches the other.
 */
final class AuthGuards
{
    /** The admin panel. The name stays `web`, the guard the staff roles and permissions are stored under. */
    public const string STAFF = 'web';

    /** The shop and the member panel; the default guard of every request outside the admin panel. */
    public const string MEMBER = 'customer';
}
