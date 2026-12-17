<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;

/**
 * A gallery group is part of its page (spec 095): whoever may see the page sees its groups, and whoever may edit the page adds,
 * changes, orders and removes them. No permission of its own, so no role has to be granted anything new.
 */
final class GalleryGroupPolicy extends PermissionPolicy
{
    protected function subject(): string
    {
        return 'Page';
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

    #[\Override]
    public function reorder(AuthUser $user): bool
    {
        return $this->update($user);
    }
}
