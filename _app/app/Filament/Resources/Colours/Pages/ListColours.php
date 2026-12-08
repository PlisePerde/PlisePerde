<?php

declare(strict_types=1);

namespace App\Filament\Resources\Colours\Pages;

use App\Filament\Resources\Colours\ColourResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

final class ListColours extends ListRecords
{
    #[\Override]
    protected static string $resource = ColourResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
