<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProductionCapacities\Pages;

use App\Filament\Resources\ProductionCapacities\ProductionCapacityResource;
use App\Filament\Resources\ProductionCapacities\ReplanNotice;
use Filament\Resources\Pages\CreateRecord;

final class CreateProductionCapacity extends CreateRecord
{
    #[\Override]
    protected static string $resource = ProductionCapacityResource::class;

    protected function afterCreate(): void
    {
        ReplanNotice::send();
    }
}
