<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;

/**
 * Carriers, their zones and their rates are all governed by the same "ShippingCarrier" permissions: editing the carrier
 * lets an admin manage its rows; carriers are seeded and never created or deleted (blueprint admin-shipping-rule.md).
 */
final class ShippingCarrierZonePolicy extends PermissionPolicy
{
    protected function subject(): string
    {
        return 'ShippingCarrier';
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
