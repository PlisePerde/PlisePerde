<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;

/**
 * InventoryMovements come from InventoryMovementService and are never created or deleted in the panel.
 */
final class InventoryMovementPolicy extends PermissionPolicy
{
    protected function subject(): string
    {
        return 'InventoryMovement';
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
