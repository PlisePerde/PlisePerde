<?php

declare(strict_types=1);

namespace App\Listeners\Audit;

use App\Models\Role;
use App\Services\Audit\AuditLogger;
use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Events\PermissionAttachedEvent;
use Spatie\Permission\Events\PermissionDetachedEvent;
use Spatie\Permission\Events\RoleAttachedEvent;
use Spatie\Permission\Events\RoleDetachedEvent;
use Spatie\Permission\Models\Permission;

/**
 * Role and permission assignments are audited (ROL-09); the event model is the subject, the names are the values.
 */
final readonly class LogPermissionChanges
{
    public function __construct(private AuditLogger $audit) {}

    public function handleRoleAttached(RoleAttachedEvent $event): void
    {
        $this->log('role_attached', $event->model, $this->roleNames($event->rolesOrIds));
    }

    public function handleRoleDetached(RoleDetachedEvent $event): void
    {
        $this->log('role_detached', $event->model, $this->roleNames($event->rolesOrIds));
    }

    public function handlePermissionAttached(PermissionAttachedEvent $event): void
    {
        $this->log('permission_attached', $event->model, $this->permissionNames($event->permissionsOrIds));
    }

    public function handlePermissionDetached(PermissionDetachedEvent $event): void
    {
        $this->log('permission_detached', $event->model, $this->permissionNames($event->permissionsOrIds));
    }

    /**
     * @param  list<string>  $names
     */
    private function log(string $event, Model $subject, array $names): void
    {
        $this->audit->record('authorization', $event, 'authorization.'.$event, ['names' => $names], $subject);
    }

    /**
     * @return list<string>
     */
    private function roleNames(mixed $rolesOrIds): array
    {
        return $this->names(Role::class, $rolesOrIds);
    }

    /**
     * @return list<string>
     */
    private function permissionNames(mixed $permissionsOrIds): array
    {
        return $this->names(Permission::class, $permissionsOrIds);
    }

    /**
     * @param  class-string<Role|Permission>  $model
     * @return list<string>
     */
    private function names(string $model, mixed $values): array
    {
        $names = [];

        foreach (is_iterable($values) ? $values : [$values] as $value) {
            $names[] = match (true) {
                $value instanceof Model => (string) $value->getAttribute('name'),
                is_int($value) => (string) ($model::query()->whereKey($value)->value('name') ?? $value),
                default => (string) $value,
            };
        }

        return $names;
    }
}
