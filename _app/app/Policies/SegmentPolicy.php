<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;

/**
 * Segments are never deleted: promotions may name them; switch them off instead.
 */
final class SegmentPolicy extends PermissionPolicy
{
    protected function subject(): string
    {
        return 'Segment';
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
