<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;

/**
 * ReturnRequests come from ReturnRequestService and are never created or deleted in the panel.
 */
final class ReturnRequestPolicy extends PermissionPolicy
{
    protected function subject(): string
    {
        return 'ReturnRequest';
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
