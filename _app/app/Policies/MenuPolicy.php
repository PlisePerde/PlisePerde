<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;

/**
 * Menus are emptied, never deleted: a location keeps its record so the storefront falls back predictably.
 */
final class MenuPolicy extends PermissionPolicy
{
    protected function subject(): string
    {
        return 'Menu';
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
