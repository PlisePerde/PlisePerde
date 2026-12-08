<?php

declare(strict_types=1);

namespace App\Filament\Resources\Roles\Concerns;

use App\Authorization\RoleCeiling;
use App\Enums\StaffRole;
use App\Filament\Support\RoleFormPermissions;
use Filament\Notifications\Notification;
use Illuminate\Support\Collection;

/**
 * The role screen refuses to give the workshop or installer role a permission above its hard limits (PER-08) and keeps the stored
 * code of a staff role: renaming it would silently drop the limits and every rule that reads the code (ROL-01).
 */
trait RefusesForbiddenRoleChanges
{
    /**
     * @param  Collection<array-key, mixed>  $permissions
     */
    private function refuseForbiddenRoleChange(string $storedName, string $submittedName, Collection $permissions): void
    {
        if (StaffRole::tryFrom($storedName) !== null && $storedName !== $submittedName) {
            $this->refuseRoleChange((string) __('admin_roles.staff_role_name_is_fixed'));
        }

        $violations = RoleCeiling::violations($submittedName, array_values(array_map(static fn (mixed $permission): string => (string) $permission, $permissions->all())));

        if ($violations !== []) {
            $this->refuseRoleChange($this->ceilingMessage($submittedName, $violations));
        }
    }

    /**
     * @param  list<string>  $violations
     */
    private function ceilingMessage(string $roleName, array $violations): string
    {
        $labels = RoleFormPermissions::labels();

        return (string) __('admin_roles.restricted_role_permissions', [
            'role' => StaffRole::from($roleName)->label(),
            'permissions' => implode(', ', array_map(static fn (string $name): string => $labels[$name] ?? $name, $violations)),
        ]);
    }

    private function refuseRoleChange(string $message): void
    {
        Notification::make()->danger()->title($message)->persistent()->send();

        $this->halt(shouldRollbackDatabaseTransaction: true);
    }
}
