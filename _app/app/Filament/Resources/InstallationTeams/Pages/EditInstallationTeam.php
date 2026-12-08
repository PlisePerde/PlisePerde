<?php

declare(strict_types=1);

namespace App\Filament\Resources\InstallationTeams\Pages;

use App\Filament\Resources\InstallationTeams\InstallationTeamResource;
use Filament\Resources\Pages\EditRecord;

final class EditInstallationTeam extends EditRecord
{
    use TracksTeamMembers;

    #[\Override]
    protected static string $resource = InstallationTeamResource::class;

    // Runs while the old members are still stored: the relationship is saved after validation.
    protected function beforeValidate(): void
    {
        $this->rememberMembers();
    }

    protected function afterSave(): void
    {
        $this->storeMembers();
    }
}
