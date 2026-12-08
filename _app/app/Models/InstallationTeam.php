<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\RecordsAudit;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * A field team that takes appointments; `daily_capacity` is the most appointments it takes per day (Q-108).
 *
 * @property int $id
 * @property string $public_id
 * @property string $name
 * @property int $daily_capacity
 * @property bool $is_active
 * @property list<int>|null $coverage_district_ids districts the team serves; empty or null means the whole service area (B-008)
 */
#[Fillable(['name', 'daily_capacity', 'is_active', 'coverage_district_ids'])]
final class InstallationTeam extends Model
{
    use RecordsAudit;

    public const string AUDIT_LOG = 'settings';

    use HasPublicId;

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'coverage_district_ids' => 'array'];
    }

    /**
     * Whether the team goes to this district: a team with no list goes everywhere, and a visit with no district cannot be judged.
     */
    public function covers(?int $districtId): bool
    {
        $covered = array_map(intval(...), (array) $this->coverage_district_ids);

        return $covered === [] || $districtId === null || in_array($districtId, $covered, true);
    }

    /**
     * @return BelongsToMany<User, $this, InstallationTeamMember, 'pivot'>
     */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'installation_team_members', 'installation_team_id', 'user_id')->using(InstallationTeamMember::class)->withPivot('is_lead', 'created_at');
    }
}
