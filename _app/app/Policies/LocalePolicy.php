<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;

/**
 * Languages are managed by the administrator only. A language is never deleted: it is switched off, so its content stays
 * (docs/04-database/schema/core.md "locales").
 */
final class LocalePolicy extends PermissionPolicy
{
    protected function subject(): string
    {
        return 'Locale';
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
    public function forceDelete(AuthUser $user): bool
    {
        return false;
    }

    #[\Override]
    public function forceDeleteAny(AuthUser $user): bool
    {
        return false;
    }

    #[\Override]
    public function replicate(AuthUser $user): bool
    {
        return false;
    }
}
