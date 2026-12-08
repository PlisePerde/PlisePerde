<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\StaffRole;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

final class UserPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:User');
    }

    public function view(AuthUser $authUser): bool
    {
        return $authUser->can('View:User');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:User');
    }

    public function update(AuthUser $authUser, ?User $target = null): bool
    {
        return $authUser->can('Update:User') && ! $this->outranks($target, $authUser);
    }

    /**
     * A user row is never deleted (SCR-12): staff accounts are suspended, customer accounts are anonymised.
     */
    public function delete(AuthUser $authUser, ?User $target = null): bool
    {
        return false;
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return false;
    }

    /**
     * Suspending or reactivating another staff account; nobody locks out their own session.
     */
    public function suspend(AuthUser $authUser, User $target): bool
    {
        return $authUser->can('Update:User') && ! $this->outranks($target, $authUser) && ! $this->isSelf($target, $authUser);
    }

    public function restore(AuthUser $authUser): bool
    {
        return $authUser->can('Restore:User');
    }

    public function forceDelete(AuthUser $authUser, ?User $target = null): bool
    {
        return false;
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return false;
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:User');
    }

    public function replicate(AuthUser $authUser): bool
    {
        return $authUser->can('Replicate:User');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:User');
    }

    /**
     * Nobody removes their own account from the user list: it would end the session that is doing the work.
     */
    private function isSelf(?User $target, AuthUser $actor): bool
    {
        return $target instanceof User && $target->is($actor);
    }

    /**
     * A super admin account is changed only by a super admin: otherwise a staff member who may edit users could set a new password
     * or e-mail on it and take it over.
     */
    private function outranks(?User $target, AuthUser $actor): bool
    {
        return $target instanceof User && $target->hasRole(StaffRole::SuperAdmin->value) && (! method_exists($actor, 'hasRole') || ! $actor->hasRole(StaffRole::SuperAdmin->value));
    }
}
