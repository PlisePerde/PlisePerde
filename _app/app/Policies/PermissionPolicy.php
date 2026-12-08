<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;

/**
 * Policy that maps every ability to a Shield permission "Action:Subject" (GVN-09, ROL-10).
 */
abstract class PermissionPolicy
{
    /**
     * The permission subject, e.g. "Product".
     */
    abstract protected function subject(): string;

    public function viewAny(AuthUser $user): bool
    {
        return $this->allows($user, 'ViewAny');
    }

    public function view(AuthUser $user): bool
    {
        return $this->allows($user, 'View');
    }

    public function create(AuthUser $user): bool
    {
        return $this->allows($user, 'Create');
    }

    public function update(AuthUser $user): bool
    {
        return $this->allows($user, 'Update');
    }

    public function delete(AuthUser $user): bool
    {
        return $this->allows($user, 'Delete');
    }

    public function deleteAny(AuthUser $user): bool
    {
        return $this->allows($user, 'DeleteAny');
    }

    public function restore(AuthUser $user): bool
    {
        return $this->allows($user, 'Restore');
    }

    public function restoreAny(AuthUser $user): bool
    {
        return $this->allows($user, 'RestoreAny');
    }

    public function forceDelete(AuthUser $user): bool
    {
        return $this->allows($user, 'ForceDelete');
    }

    public function forceDeleteAny(AuthUser $user): bool
    {
        return $this->allows($user, 'ForceDeleteAny');
    }

    public function replicate(AuthUser $user): bool
    {
        return $this->allows($user, 'Replicate');
    }

    public function reorder(AuthUser $user): bool
    {
        return $this->allows($user, 'Reorder');
    }

    private function allows(AuthUser $user, string $action): bool
    {
        return $user->can($action.':'.$this->subject());
    }
}
