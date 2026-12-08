<?php

declare(strict_types=1);

namespace App\Filament\Resources\Materials\Pages;

use App\Filament\Resources\Materials\Actions\MaterialUsageAction;
use App\Filament\Resources\Materials\Actions\StockAdjustmentAction;
use App\Filament\Resources\Materials\MaterialResource;
use Filament\Resources\Pages\EditRecord;

final class EditMaterial extends EditRecord
{
    #[\Override]
    protected static string $resource = MaterialResource::class;

    protected function getHeaderActions(): array
    {
        return [MaterialUsageAction::make(), StockAdjustmentAction::make()];
    }
}
