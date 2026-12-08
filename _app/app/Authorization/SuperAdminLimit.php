<?php

declare(strict_types=1);

namespace App\Authorization;

use App\Enums\StaffRole;
use App\Models\User;

/**
 * The super admin bypasses every permission check (Shield `define_via_gate`), so the number of such accounts is capped by
 * `security.max_super_admins` (PKG-06, ADR 0090). Granting the role beyond the cap is refused; keeping it never is.
 */
final readonly class SuperAdminLimit
{
    public function max(): int
    {
        return config()->integer('security.max_super_admins');
    }

    public function allowsAnother(): bool
    {
        return $this->counted() < $this->max();
    }

    public function exceeded(): bool
    {
        return $this->counted() > $this->max();
    }

    /** The protected maintenance account takes none of the shop's places (ADR 0298). */
    private function counted(): int
    {
        return User::role(StaffRole::SuperAdmin->value)->where('users.is_protected', false)->count();
    }
}
