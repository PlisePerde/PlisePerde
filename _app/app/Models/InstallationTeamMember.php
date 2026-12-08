<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * A user's membership in an installation team; the table records only when the membership began.
 */
#[Fillable(['installation_team_id', 'user_id', 'is_lead', 'created_at'])]
final class InstallationTeamMember extends Pivot
{
    public const null UPDATED_AT = null;

    #[\Override]
    protected $table = 'installation_team_members';

    #[\Override]
    public $incrementing = true;

    /**
     * A pivot normally borrows the owner's timestamp columns; this table has no `updated_at`.
     */
    public function getUpdatedAtColumn(): ?string
    {
        return null;
    }
}
