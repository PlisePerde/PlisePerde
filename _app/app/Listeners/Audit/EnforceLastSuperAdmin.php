<?php

declare(strict_types=1);

namespace App\Listeners\Audit;

use App\Enums\StaffRole;
use App\Exceptions\LastSuperAdminException;
use App\Exceptions\ProtectedAccountException;
use App\Models\Role;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Spatie\Permission\Events\RoleDetachedEvent;

/**
 * Safety net: if removing a role leaves the system without any super admin, the role is given back and the change is refused
 * (T-1B.7.03.e). The permission package fires this event after the detach. The check and the restore run under one lock, so two
 * simultaneous detaches are handled one after the other; the role comes back through the relation, which fires no second
 * "role attached" event, and one refusal entry replaces that noise in the audit trail (ADR 0028).
 */
final readonly class EnforceLastSuperAdmin
{
    private const string LOCK = 'last-super-admin';

    public function __construct(private AuditLogger $audit) {}

    public function handle(RoleDetachedEvent $event): void
    {
        $user = $event->model;

        // Only taking away the super admin role itself can leave the shop without one; without this check, removing any role
        // while no super admin exists would hand that role to the account.
        if (! $user instanceof User || ! $this->detachesSuperAdmin($event->rolesOrIds)) {
            return;
        }

        $restored = Cache::lock(self::LOCK, 10)->block(5, function () use ($user): bool {
            if (! $user->is_protected && User::role(StaffRole::SuperAdmin->value)->exists()) {
                return false;
            }

            $user->roles()->attach(Role::findByName(StaffRole::SuperAdmin->value));
            $user->forgetCachedPermissions();

            return true;
        });

        if ($restored) {
            $this->audit->record('authorization', 'last_super_admin_protected', 'authorization.last_super_admin_protected', [], $user);

            throw $user->is_protected ? ProtectedAccountException::create() : LastSuperAdminException::create();
        }
    }

    private function detachesSuperAdmin(mixed $rolesOrIds): bool
    {
        $superAdmin = Role::findByName(StaffRole::SuperAdmin->value);

        foreach (is_iterable($rolesOrIds) ? $rolesOrIds : [$rolesOrIds] as $role) {
            if ((string) ($role instanceof Model ? $role->getKey() : $role) === (string) $superAdmin->getKey()) {
                return true;
            }
        }

        return false;
    }
}
