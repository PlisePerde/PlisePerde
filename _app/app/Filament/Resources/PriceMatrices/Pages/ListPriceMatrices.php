<?php

declare(strict_types=1);

namespace App\Filament\Resources\PriceMatrices\Pages;

use App\Filament\Concerns\KeepsFiltersOutOfTheAddress;
use App\Filament\Resources\PriceMatrices\PriceMatrixResource;
use Filament\Resources\Pages\ListRecords;

final class ListPriceMatrices extends ListRecords
{
    use KeepsFiltersOutOfTheAddress;

    #[\Override]
    protected static string $resource = PriceMatrixResource::class;

    protected function getHeaderActions(): array
    {
        return PriceMatrixResource::headerActions();
    }
}
