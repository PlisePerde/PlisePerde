<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;

/**
 * Bank movements belong to whoever may decide bank transfers; nobody types, edits or deletes one.
 */
final class BankStatementLinePolicy
{
    private const string PERMISSION = 'approve_bank_transfer';

    public function viewAny(AuthUser $user): bool
    {
        return $user->can(self::PERMISSION);
    }

    public function view(AuthUser $user): bool
    {
        return $user->can(self::PERMISSION);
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
