<?php

declare(strict_types=1);

namespace App\Filament\Resources\PriceMatrices\Pages;

use App\Filament\Resources\PriceMatrices\PriceMatrixResource;
use App\Filament\Resources\PriceMatrices\PriceTableReading;
use Filament\Resources\Pages\ViewRecord;

final class ViewPriceMatrix extends ViewRecord
{
    #[\Override]
    protected static string $resource = PriceMatrixResource::class;

    protected function getHeaderActions(): array
    {
        return [PriceTableReading::testSize(), ...PriceMatrixResource::recordActions()];
    }
}
