<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\Role;
use App\Services\Audit\AuditLogger;

/**
 * A role that is created or deleted is audited by its own rows, because a role without permissions raises no permission event (ROL-09).
 */
final readonly class RoleAuditObserver
{
    public function __construct(private AuditLogger $audit) {}

    public function created(Role $role): void
    {
        $this->audit->record('authorization', 'role_created', 'authorization.role_created', ['names' => [$role->name]], $role);
    }

    public function deleted(Role $role): void
    {
        $this->audit->record('authorization', 'role_deleted', 'authorization.role_deleted', ['names' => [$role->name]], $role);
    }
}
