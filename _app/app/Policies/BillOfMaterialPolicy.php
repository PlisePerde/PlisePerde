<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\BillOfMaterial;
use Illuminate\Foundation\Auth\User as AuthUser;

/**
 * Recipe versions are never deleted: orders keep their version id in the production snapshot (URT-05).
 */
final class BillOfMaterialPolicy extends PermissionPolicy
{
    protected function subject(): string
    {
        return 'BillOfMaterial';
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

    /**
     * Only a draft can be changed; an active or superseded version is read only, a change is a new version (SIP-11).
     */
    #[\Override]
    public function update(AuthUser $user, ?BillOfMaterial $recipe = null): bool
    {
        return (! $recipe instanceof BillOfMaterial || $recipe->status === 'draft') && parent::update($user);
    }
}
