<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;

/**
 * Questions come from visitors and are never created or deleted by staff; they are rejected instead.
 */
final class ProductQuestionPolicy extends PermissionPolicy
{
    protected function subject(): string
    {
        return 'ProductQuestion';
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
