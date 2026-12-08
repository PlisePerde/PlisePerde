<?php

declare(strict_types=1);

namespace App\Services\Services;

use App\Models\InstallationTeam;
use App\Services\Audit\AuditLogger;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;

/**
 * Who leads a team (at most one, AP-03) and the record of who joined or left it (AP-04).
 */
final readonly class TeamMembership
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * @return list<string> the public ids of the members now
     */
    public function members(InstallationTeam $team): array
    {
        return array_values(array_map(strval(...), DB::table('installation_team_members as m')->join('users as u', 'u.id', '=', 'm.user_id')->where('m.installation_team_id', $team->id)->orderBy('u.public_id')->pluck('u.public_id')->all()));
    }

    public function leadId(InstallationTeam $team): ?int
    {
        $id = DB::table('installation_team_members')->where('installation_team_id', $team->id)->where('is_lead', true)->value('user_id');

        return is_numeric($id) ? (int) $id : null;
    }

    /**
     * Called after the members were saved: sets the one lead among them and writes what changed.
     *
     * @param  list<string>  $before
     */
    public function save(InstallationTeam $team, array $before, ?int $leadBefore, ?int $leadId, ?Authenticatable $actor): void
    {
        DB::transaction(function () use ($team, $leadId): void {
            $rows = DB::table('installation_team_members')->where('installation_team_id', $team->id);
            (clone $rows)->update(['is_lead' => false]);

            if ($leadId !== null) {
                (clone $rows)->where('user_id', $leadId)->update(['is_lead' => true]);
            }
        });

        $after = $this->members($team);
        $changes = array_filter(['added' => array_values(array_diff($after, $before)), 'removed' => array_values(array_diff($before, $after)), 'lead_changed' => $leadBefore !== $this->leadId($team) ? true : null]);

        if ($changes !== []) {
            $this->audit->record('settings', 'team_members_changed', 'Installation team members changed', $changes, $team, $actor);
        }
    }
}
