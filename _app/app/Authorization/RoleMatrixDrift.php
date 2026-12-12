<?php

declare(strict_types=1);

namespace App\Authorization;

use App\Enums\StaffRole;
use App\Models\Role;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * Compares what each staff role holds with the matrix of docs/06-panels/roles-permissions.md and, on request, makes it equal.
 * `RoleSeeder` only ever adds, so a retired or wrongly granted permission stays on an installed system until this runs (L3-005).
 * The super admin passes through the gate and has no matrix row, so it is never compared.
 */
final class RoleMatrixDrift
{
    /**
     * @return array<string, array{missing: list<string>, extra: list<string>}> role name => differences; only roles that differ
     */
    public function report(): array
    {
        $report = [];

        foreach (StaffRole::cases() as $staffRole) {
            if ($staffRole === StaffRole::SuperAdmin) {
                continue;
            }

            $role = Role::query()->where('name', $staffRole->value)->where('guard_name', 'web')->first();
            $wanted = [...CustomPermissions::forRole($staffRole), ...ResourcePermissions::forRole($staffRole)];
            $held = $role instanceof Role ? $role->getPermissionNames()->all() : [];
            $missing = array_values(array_diff($wanted, $held));
            $extra = array_values(array_diff($held, $wanted));

            if ($missing !== [] || $extra !== []) {
                sort($missing);
                sort($extra);
                $report[$staffRole->value] = ['missing' => $missing, 'extra' => $extra];
            }
        }

        return $report;
    }

    /**
     * Gives back what the matrix grants and takes away what it does not. Permissions that do not exist yet are left to `RoleSeeder`.
     *
     * @return array<string, array{missing: list<string>, extra: list<string>}> what was changed
     */
    public function apply(): array
    {
        $report = $this->report();

        foreach ($report as $name => $difference) {
            $role = Role::query()->where('name', $name)->where('guard_name', 'web')->firstOrFail();
            $role->givePermissionTo(array_values(array_intersect($difference['missing'], Permission::query()->where('guard_name', 'web')->pluck('name')->all())));
            $role->revokePermissionTo($difference['extra']);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $report;
    }
}
