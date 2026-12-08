<?php

declare(strict_types=1);

namespace App\Filament\Resources\ColourSeries\Pages;

use App\Filament\Resources\ColourSeries\ColourSeriesResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

final class ListColourSeries extends ListRecords
{
    #[\Override]
    protected static string $resource = ColourSeriesResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
