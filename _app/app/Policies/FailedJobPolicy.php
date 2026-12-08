<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;

/**
 * Failed jobs come from the queue: nobody creates them. Retrying is "Update"; removing one has no role grant, so only
 * the super admin may (blueprint admin-failed-jobs §4).
 */
final class FailedJobPolicy extends PermissionPolicy
{
    protected function subject(): string
    {
        return 'FailedJob';
    }

    #[\Override]
    public function create(AuthUser $user): bool
    {
        return false;
    }

    #[\Override]
    public function deleteAny(AuthUser $user): bool
    {
        return false;
    }
}
