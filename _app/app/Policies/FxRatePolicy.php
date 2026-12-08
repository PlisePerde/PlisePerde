<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;

/**
 * Exchange rates (blueprint admin-regions-tax-fx.md): the rows are written only by the rate fetch (TCMB), so no screen creates,
 * edits or deletes one; the list is read only.
 */
final class FxRatePolicy extends PermissionPolicy
{
    protected function subject(): string
    {
        return 'FxRate';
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

    #[\Override]
    public function update(AuthUser $user): bool
    {
        return false;
    }
}
