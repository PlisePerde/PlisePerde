<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;

/**
 * Offers are switched off, not deleted: their daily statistics stay readable.
 */
final class OfferPolicy extends PermissionPolicy
{
    protected function subject(): string
    {
        return 'Offer';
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
