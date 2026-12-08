<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;

/**
 * Counters are written by the storefront only; staff resolve them, never create or delete them (SSY-11).
 */
final class NotFoundHitPolicy extends PermissionPolicy
{
    protected function subject(): string
    {
        return 'NotFoundHit';
    }

    #[\Override]
    public function create(AuthUser $user): bool
    {
        return false;
    }

    #[\Override]
    public function delete(AuthUser $user): bool
    {
        return false;
    }

    #[\Override]
    public function deleteAny(AuthUser $user): bool
    {
        return false;
    }
}
