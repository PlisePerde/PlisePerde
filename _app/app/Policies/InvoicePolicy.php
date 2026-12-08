<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;

/**
 * Legal documents come from the integrator and are never created, changed or deleted by hand in the panel (DOK-27);
 * "update" only stands for the retry and manual number actions.
 */
final class InvoicePolicy extends PermissionPolicy
{
    protected function subject(): string
    {
        return 'Invoice';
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
