<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;

/**
 * BankTransferPayments come from checkout and are never created or deleted in the panel (SCO-12).
 */
final class BankTransferPaymentPolicy extends PermissionPolicy
{
    protected function subject(): string
    {
        return 'BankTransferPayment';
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
