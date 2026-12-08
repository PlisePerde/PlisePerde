<?php

declare(strict_types=1);

namespace App\Listeners\Audit;

use App\Authorization\SuperAdminLimit;
use App\Enums\StaffRole;
use App\Exceptions\SuperAdminLimitException;
use App\Models\User;
use Spatie\Permission\Events\RoleAttachedEvent;

/**
 * Safety net behind the user form: if giving the super admin role pushes the count over `security.max_super_admins`, the role
 * is taken back and the change is refused. The permission package fires this event after the attach.
 */
final readonly class EnforceSuperAdminLimit
{
    public function __construct(private SuperAdminLimit $limit) {}

    public function handle(RoleAttachedEvent $event): void
    {
        $user = $event->model;

        if (! $user instanceof User || ! $user->hasRole(StaffRole::SuperAdmin->value) || ! $this->limit->exceeded()) {
            return;
        }

        $user->removeRole(StaffRole::SuperAdmin->value);

        throw SuperAdminLimitException::create($this->limit->max());
    }
}
