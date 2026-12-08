<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\StaffRole;
use App\Models\Role;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

final class RolePolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:Role');
    }

    public function view(AuthUser $authUser, Role $role): bool
    {
        return $authUser->can('View:Role');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:Role');
    }

    public function update(AuthUser $authUser, Role $role): bool
    {
        return $authUser->can('Update:Role') && ! $this->isProtected($role, $authUser);
    }

    public function delete(AuthUser $authUser, Role $role): bool
    {
        return $authUser->can('Delete:Role') && ! $this->isProtected($role, $authUser) && ! $this->isInUse($role);
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:Role');
    }

    public function restore(AuthUser $authUser, Role $role): bool
    {
        return $authUser->can('Restore:Role');
    }

    public function forceDelete(AuthUser $authUser, Role $role): bool
    {
        return $authUser->can('ForceDelete:Role');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:Role');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:Role');
    }

    public function replicate(AuthUser $authUser, Role $role): bool
    {
        return $authUser->can('Replicate:Role');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:Role');
    }

    /**
     * The seven staff roles are never deleted and a role that still has users cannot be (ROL-01, Role::delete); the policy
     * says so up front, so the screen offers no button that can only end in an error, even for the super admin.
     */
    private function isInUse(Role $role): bool
    {
        return in_array($role->name, StaffRole::names(), true) || $role->users()->exists();
    }

    /**
     * The super admin role's permission set is changed only by a super admin, so nobody can widen their own rights through it.
     */
    private function isProtected(Role $role, AuthUser $actor): bool
    {
        return $role->name === StaffRole::SuperAdmin->value && (! method_exists($actor, 'hasRole') || ! $actor->hasRole(StaffRole::SuperAdmin->value));
    }
}
