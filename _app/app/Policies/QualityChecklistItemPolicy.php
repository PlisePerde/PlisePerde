<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;

/**
 * Quality checklist items are switched off, never deleted, so stored results keep their item (URT-18).
 */
final class QualityChecklistItemPolicy extends PermissionPolicy
{
    protected function subject(): string
    {
        return 'QualityChecklistItem';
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
