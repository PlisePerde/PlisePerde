<?php

declare(strict_types=1);

namespace App\Filament\Resources\ServiceRegions\Pages;

use App\Filament\Resources\ServiceRegions\ServiceRegionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

final class ListServiceRegions extends ListRecords
{
    #[\Override]
    protected static string $resource = ServiceRegionResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
