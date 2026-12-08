<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;

/**
 * PurchaseOrders are never deleted: stock movements reference them with RESTRICT (SIP-13); retire one with is_active instead.
 */
final class PurchaseOrderPolicy extends PermissionPolicy
{
    protected function subject(): string
    {
        return 'PurchaseOrder';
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
