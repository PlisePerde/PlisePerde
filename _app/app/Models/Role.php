<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\StaffRole;
use App\Exceptions\RoleInUseException;
use App\Models\Concerns\HasPublicId;
use App\Observers\RoleAuditObserver;
use App\Services\Identity\AuthGuards;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Spatie\Permission\Models\Role as SpatieRole;

/**
 * The package's role with a public identifier, so the role screens never carry the internal id in their address
 * (AGENTS.md rule 4). Registered as `permission.models.role`.
 *
 * @property string $public_id
 */
#[Fillable(['name', 'guard_name'])]
#[ObservedBy(RoleAuditObserver::class)]
final class Role extends SpatieRole
{
    use HasPublicId;

    /** Roles belong to the account, whichever sign-in the request runs under (ADR-0747). */
    protected string $guard_name = AuthGuards::STAFF;

    /**
     * The seven staff roles and a role that still has users are never deleted (ROL-01). Checked here and not in a "deleting"
     * listener: the package's own listener detaches the users first, after which a role in use looks free.
     *
     * @throws RoleInUseException
     */
    #[\Override]
    public function delete(): ?bool
    {
        if (in_array($this->name, StaffRole::names(), true) || $this->users()->exists()) {
            throw RoleInUseException::create();
        }

        return parent::delete();
    }
}
