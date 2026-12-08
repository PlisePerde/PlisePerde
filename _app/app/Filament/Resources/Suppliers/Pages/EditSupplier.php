<?php

declare(strict_types=1);

namespace App\Filament\Resources\Suppliers\Pages;

use App\Filament\Resources\Suppliers\SupplierHistoryAction;
use App\Filament\Resources\Suppliers\SupplierResource;
use Filament\Resources\Pages\EditRecord;

final class EditSupplier extends EditRecord
{
    #[\Override]
    protected static string $resource = SupplierResource::class;

    protected function getHeaderActions(): array
    {
        return [SupplierHistoryAction::make()];
    }
}
