<?php

declare(strict_types=1);

namespace App\Services\Staff;

use App\Authorization\CustomPermissions;
use App\Authorization\ResourcePermissions;
use App\Enums\StaffRole;
use App\Models\Role;
use Illuminate\Support\Facades\DB;

/**
 * How a role's permissions differ from the shipped matrix, and which of a change touch money, personal data or the system
 * itself (DG-02).
 */
final class RolePermissionDiff
{
    private const array SENSITIVE_PREFIXES = ['manage_settings_', 'manage_backups', 'update_critical_settings', 'view_personal_data', 'export_data', 'view_costs', 'view_activity_log', 'refund', 'manage_roles'];

    private const array SENSITIVE_SUFFIXES = [':Role', ':User'];

    /**
     * @return list<string>|null the shipped permissions of a staff role; null for a role of the shop's own
     */
    public static function defaults(string $role): ?array
    {
        $staff = StaffRole::tryFrom($role);

        return $staff === null ? null : array_values(array_unique([...CustomPermissions::forRole($staff), ...ResourcePermissions::forRole($staff)]));
    }

    /**
     * @return list<string>
     */
    public static function namesOf(Role $role): array
    {
        return array_values(array_map(strval(...), DB::table('role_has_permissions as r')->join('permissions as p', 'p.id', '=', 'r.permission_id')->where('r.role_id', $role->getKey())->orderBy('p.name')->pluck('p.name')->all()));
    }

    /**
     * @param  list<string>  $before
     * @param  list<string>  $after
     * @return array{added: list<string>, removed: list<string>}
     */
    public static function between(array $before, array $after): array
    {
        $added = array_values(array_diff($after, $before));
        $removed = array_values(array_diff($before, $after));
        sort($added);
        sort($removed);

        return ['added' => $added, 'removed' => $removed];
    }

    public static function isSensitive(string $permission): bool
    {
        return array_any(self::SENSITIVE_PREFIXES, static fn (string $prefix): bool => str_starts_with($permission, $prefix))
            || array_any(self::SENSITIVE_SUFFIXES, static fn (string $suffix): bool => str_ends_with($permission, $suffix));
    }

    /**
     * The names, the sensitive ones marked.
     *
     * @param  list<string>  $permissions
     * @param  array<string, string>  $labels  permission name => the label the role screen shows
     */
    public static function listed(array $permissions, array $labels = []): string
    {
        return $permissions === [] ? '—' : implode(', ', array_map(static fn (string $name): string => ($labels[$name] ?? $name).(self::isSensitive($name) ? ' ('.__('order_ops.roles.sensitive').')' : ''), $permissions));
    }
}
