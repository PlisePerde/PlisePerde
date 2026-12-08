<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;

/**
 * A version follows the permissions of its document; versions are never deleted, their lifecycle actions guard themselves (RA-045, RA-079).
 */
final class LegalDocumentVersionPolicy extends PermissionPolicy
{
    protected function subject(): string
    {
        return 'LegalDocument';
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

    #[\Override]
    public function create(AuthUser $user): bool
    {
        return false;
    }
}
