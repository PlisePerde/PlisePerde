<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;

/**
 * Promotions are never deleted: redemptions reference them with RESTRICT; end or pause them instead.
 */
final class PromotionPolicy extends PermissionPolicy
{
    protected function subject(): string
    {
        return 'Promotion';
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
