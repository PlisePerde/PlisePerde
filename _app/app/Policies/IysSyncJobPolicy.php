<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;

/**
 * Failed İYS reports are read by the roles that read the message log; the rows belong to the sync services, so nobody
 * creates, changes or removes them (blueprint admin-notification-followups §5).
 */
final class IysSyncJobPolicy extends PermissionPolicy
{
    protected function subject(): string
    {
        return 'IysSyncJob';
    }

    #[\Override]
    public function create(AuthUser $user): bool
    {
        return false;
    }

    #[\Override]
    public function update(AuthUser $user): bool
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
