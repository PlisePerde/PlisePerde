<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;

/**
 * Sales zones (blueprint admin-regions-tax-fx.md): the seeded zones are edited, never created or deleted from a screen; their
 * countries and VAT rates have their own policies, which follow the zone's "Update" permission.
 */
final class ZonePolicy extends PermissionPolicy
{
    protected function subject(): string
    {
        return 'Zone';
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
