<?php

declare(strict_types=1);

namespace App\Listeners\Audit;

use App\Authorization\RoleCeiling;
use App\Enums\StaffRole;
use App\Exceptions\RoleLimitException;
use App\Models\Role;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Events\PermissionAttachedEvent;
use Spatie\Permission\Events\RoleAttachedEvent;
use Spatie\Permission\Models\Permission;

/**
 * Safety net behind the user and role forms (PER-08): a second role next to workshop or installer, or a forbidden permission on one
 * of those roles, is taken back and the change is refused. The package fires these events after the attach.
 */
final readonly class EnforceRestrictedRoles
{
    public function __construct(private AuditLogger $audit) {}

    public function handleRoleAttached(RoleAttachedEvent $event): void
    {
        $user = $event->model;

        if (! $user instanceof User) {
            return;
        }

        $held = array_values($user->roles()->get()->map(static fn (Model $held): string => (string) $held->getAttribute('name'))->all());

        if (RoleCeiling::combinationAllowed($held)) {
            return;
        }

        $user->roles()->detach($this->roleIds($event->rolesOrIds));
        $user->unsetRelation('roles');
        $this->audit->record('authorization', 'restricted_role_protected', 'authorization.restricted_role_protected', ['roles' => $held], $user);

        throw RoleLimitException::combination();
    }

    public function handlePermissionAttached(PermissionAttachedEvent $event): void
    {
        $role = $event->model;

        if (! $role instanceof Role || ! RoleCeiling::isRestricted($role->name)) {
            return;
        }

        $attached = $this->permissionNames($event->permissionsOrIds);
        $violations = RoleCeiling::violations($role->name, $attached);

        if ($violations === []) {
            return;
        }

        $role->permissions()->detach(Permission::query()->whereIn('name', $violations)->pluck('id')->all());
        $role->forgetCachedPermissions();
        $this->audit->record('authorization', 'restricted_role_protected', 'authorization.restricted_role_protected', ['permissions' => $violations], $role);

        throw RoleLimitException::permissions(StaffRole::from($role->name)->label(), $violations);
    }

    /**
     * @return list<int>
     */
    private function roleIds(mixed $values): array
    {
        $ids = [];

        foreach (is_iterable($values) ? $values : [$values] as $value) {
            $ids[] = (int) match (true) {
                $value instanceof Model => $value->getKey(),
                is_int($value) => $value,
                default => Role::query()->where('name', (string) $value)->value('id'),
            };
        }

        return $ids;
    }

    /**
     * @return list<string>
     */
    private function permissionNames(mixed $values): array
    {
        $names = [];

        foreach (is_iterable($values) ? $values : [$values] as $value) {
            $names[] = match (true) {
                $value instanceof Model => (string) $value->getAttribute('name'),
                is_int($value) => (string) Permission::query()->whereKey($value)->value('name'),
                default => (string) $value,
            };
        }

        return $names;
    }
}
