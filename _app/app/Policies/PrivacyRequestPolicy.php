<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;

/**
 * Data-subject requests are born on the storefront and are evidence: never created or deleted in the panel.
 */
final class PrivacyRequestPolicy extends PermissionPolicy
{
    protected function subject(): string
    {
        return 'PrivacyRequest';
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
