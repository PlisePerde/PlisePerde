<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;

/**
 * Tax classes (blueprint admin-regions-tax-fx.md): the seeded classes are edited, never created or deleted from a screen.
 */
final class TaxClassPolicy extends PermissionPolicy
{
    protected function subject(): string
    {
        return 'TaxClass';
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
