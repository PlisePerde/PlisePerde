<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;

/**
 * Store reviews are written by buyers and are never created or deleted by staff; they are hidden instead (YRM-20).
 */
final class StoreReviewPolicy extends PermissionPolicy
{
    protected function subject(): string
    {
        return 'StoreReview';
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
