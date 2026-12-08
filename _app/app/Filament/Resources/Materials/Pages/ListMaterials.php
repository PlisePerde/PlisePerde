<?php

declare(strict_types=1);

namespace App\Filament\Resources\Materials\Pages;

use App\Filament\Resources\Materials\MaterialFileActions;
use App\Filament\Resources\Materials\MaterialResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

final class ListMaterials extends ListRecords
{
    #[\Override]
    protected static string $resource = MaterialResource::class;

    protected function getHeaderActions(): array
    {
        return [MaterialFileActions::export(), MaterialFileActions::import(), CreateAction::make()];
    }
}
