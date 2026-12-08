<?php

declare(strict_types=1);

namespace App\Filament\Resources\InstallationTeams\Pages;

use App\Models\InstallationTeam;
use App\Services\Services\TeamMembership;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;

/**
 * Remembers the members before a save, so that the change can be written afterwards (AP-04).
 */
trait TracksTeamMembers
{
    /** @var list<string> */
    #[Locked]
    public array $membersBefore = [];

    #[Locked]
    public ?int $leadBefore = null;

    protected function rememberMembers(): void
    {
        $record = $this->getRecord();

        if ($record instanceof InstallationTeam) {
            $this->membersBefore = app(TeamMembership::class)->members($record);
            $this->leadBefore = app(TeamMembership::class)->leadId($record);
        }
    }

    protected function storeMembers(): void
    {
        $record = $this->getRecord();
        $lead = $this->data['lead_id'] ?? null;

        if ($record instanceof InstallationTeam) {
            $chosen = is_numeric($lead) && in_array((int) $lead, array_map(intval(...), (array) ($this->data['members'] ?? [])), true) ? (int) $lead : null;
            app(TeamMembership::class)->save($record, $this->membersBefore, $this->leadBefore, $chosen, Auth::user());
        }
    }
}
