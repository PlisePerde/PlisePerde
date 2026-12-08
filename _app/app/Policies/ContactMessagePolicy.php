<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;

/**
 * Contact messages arrive through the public form; staff mark them handled and never create or delete them here.
 */
final class ContactMessagePolicy extends PermissionPolicy
{
    protected function subject(): string
    {
        return 'ContactMessage';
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
