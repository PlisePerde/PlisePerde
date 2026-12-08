<?php

declare(strict_types=1);

namespace App\Filament\Resources\Mountings\Pages;

use App\Filament\Resources\Mountings\MountingResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

final class ListMountings extends ListRecords
{
    #[\Override]
    protected static string $resource = MountingResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
