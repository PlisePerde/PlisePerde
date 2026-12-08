<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;

/**
 * Groups are switched off, never deleted: customers and their price history point at them.
 */
final class CustomerGroupPolicy extends PermissionPolicy
{
    protected function subject(): string
    {
        return 'CustomerGroup';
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
