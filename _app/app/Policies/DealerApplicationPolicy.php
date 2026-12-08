<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;

/**
 * Dealer applications arrive through the public form; staff decide them and never create or delete them here.
 */
final class DealerApplicationPolicy extends PermissionPolicy
{
    protected function subject(): string
    {
        return 'DealerApplication';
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
