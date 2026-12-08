<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;

/**
 * Rows are switched off, never deleted, so the appointment history keeps its team and checklist (admin-appointments blueprint).
 */
final class InstallationChecklistItemPolicy extends PermissionPolicy
{
    protected function subject(): string
    {
        return 'InstallationChecklistItem';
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
