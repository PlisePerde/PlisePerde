<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;

/**
 * Purchase prices follow the supplier permissions (roles-permissions.md §3.1 `supplier`).
 */
final class SupplierMaterialPolicy extends PermissionPolicy
{
    protected function subject(): string
    {
        return 'Supplier';
    }

    #[\Override]
    public function create(AuthUser $user): bool
    {
        return parent::update($user);
    }

    #[\Override]
    public function delete(AuthUser $user): bool
    {
        return parent::update($user);
    }

    #[\Override]
    public function deleteAny(AuthUser $user): bool
    {
        return parent::update($user);
    }
}
