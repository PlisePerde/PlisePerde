<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;

/**
 * Warranty terms are switched off with is_active, never deleted: old orders carry their own copy (IAD-63).
 */
final class WarrantyPolicyPolicy extends PermissionPolicy
{
    protected function subject(): string
    {
        return 'WarrantyPolicy';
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
