<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;

/**
 * Do-not-contact entries are permanent: an admin may add one, nobody edits or removes it from a screen.
 */
final class SuppressedAddressPolicy extends PermissionPolicy
{
    protected function subject(): string
    {
        return 'SuppressedAddress';
    }

    #[\Override]
    public function update(AuthUser $user): bool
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
