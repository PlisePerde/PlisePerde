<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;

/**
 * Findings are written by the system only: nobody creates or deletes them from a screen (SSY-09). On the reconciliation screen
 * `Update` means "take over" and "run now"; closing a finding of the payment review queue (roles-permissions.md §3.1
 * `payment-finding`) needs `process_refund` instead, checked again by the action.
 */
final class ReconciliationFindingPolicy extends PermissionPolicy
{
    protected function subject(): string
    {
        return 'ReconciliationFinding';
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
