<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;

/**
 * Countries of a sales zone (blueprint admin-regions-tax-fx.md): no permission of their own; whoever may update the zone may add
 * and remove its countries.
 */
final class ZoneCountryPolicy extends PermissionPolicy
{
    protected function subject(): string
    {
        return 'Zone';
    }

    #[\Override]
    public function create(AuthUser $user): bool
    {
        return $this->update($user);
    }

    #[\Override]
    public function delete(AuthUser $user): bool
    {
        return $this->update($user);
    }

    #[\Override]
    public function deleteAny(AuthUser $user): bool
    {
        return $this->update($user);
    }
}
