<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;

/**
 * Count sessions change only through StockCountService: no edit form and no deletion exists (STK-35).
 */
final class StockCountSessionPolicy extends PermissionPolicy
{
    protected function subject(): string
    {
        return 'StockCountSession';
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
