<?php

declare(strict_types=1);

namespace App\Filament\Resources\StockCounts\Pages;

use App\Filament\Resources\StockCounts\Actions\StockCountActions;
use App\Filament\Resources\StockCounts\StockCountResource;
use Filament\Resources\Pages\ListRecords;

final class ListStockCounts extends ListRecords
{
    #[\Override]
    protected static string $resource = StockCountResource::class;

    protected function getHeaderActions(): array
    {
        return [StockCountActions::start()];
    }
}
