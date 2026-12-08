<?php

declare(strict_types=1);

namespace App\Filament\Resources\InstallationTeams\Pages;

use App\Filament\Resources\InstallationTeams\InstallationTeamResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

final class ListInstallationTeams extends ListRecords
{
    #[\Override]
    protected static string $resource = InstallationTeamResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
