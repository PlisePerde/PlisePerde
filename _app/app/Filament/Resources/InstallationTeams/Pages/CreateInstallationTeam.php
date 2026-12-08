<?php

declare(strict_types=1);

namespace App\Filament\Resources\InstallationTeams\Pages;

use App\Filament\Resources\InstallationTeams\InstallationTeamResource;
use Filament\Resources\Pages\CreateRecord;

final class CreateInstallationTeam extends CreateRecord
{
    use TracksTeamMembers;

    #[\Override]
    protected static string $resource = InstallationTeamResource::class;

    protected function afterCreate(): void
    {
        $this->storeMembers();
    }
}
