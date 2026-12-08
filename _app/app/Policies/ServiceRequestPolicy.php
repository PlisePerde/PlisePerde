<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;

/**
 * Service requests come from members and are never created or deleted in the panel; they are closed (IAD-76).
 */
final class ServiceRequestPolicy extends PermissionPolicy
{
    protected function subject(): string
    {
        return 'ServiceRequest';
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
