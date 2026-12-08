<?php

declare(strict_types=1);

namespace App\Filament\Resources\InstallationChecklistItems\Pages;

use App\Filament\Resources\InstallationChecklistItems\InstallationChecklistItemResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

final class ListInstallationChecklistItems extends ListRecords
{
    #[\Override]
    protected static string $resource = InstallationChecklistItemResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
