<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use Illuminate\Foundation\Auth\User as AuthUser;

/**
 * The audit log is append-only and shows personal data: reading needs `view_activity_log` and `view_personal_data` (the same rule
 * as `AuditLogResource`); nothing can be created, changed or deleted through the panel. It exists so that `strictAuthorization()`
 * can be switched on without this model falling back to "allowed".
 */
final class ActivityPolicy
{
    public function viewAny(AuthUser $user): bool
    {
        return $user instanceof User && $user->can('view_activity_log') && $user->can('view_personal_data');
    }

    public function view(AuthUser $user): bool
    {
        return $this->viewAny($user);
    }

    public function create(AuthUser $user): bool
    {
        return false;
    }

    public function update(AuthUser $user): bool
    {
        return false;
    }

    public function delete(AuthUser $user): bool
    {
        return false;
    }

    public function deleteAny(AuthUser $user): bool
    {
        return false;
    }
}
