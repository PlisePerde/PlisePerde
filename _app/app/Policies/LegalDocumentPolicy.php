<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;

/**
 * The documents are fixed by the code; staff write their versions but never add or remove a document.
 */
final class LegalDocumentPolicy extends PermissionPolicy
{
    protected function subject(): string
    {
        return 'LegalDocument';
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
