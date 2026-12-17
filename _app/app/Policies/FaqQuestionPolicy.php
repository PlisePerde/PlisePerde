<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;

/**
 * Questions sent from the FAQ search come from visitors and are never created or deleted by staff; they are set aside instead (spec 097).
 */
final class FaqQuestionPolicy extends PermissionPolicy
{
    protected function subject(): string
    {
        return 'FaqQuestion';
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
