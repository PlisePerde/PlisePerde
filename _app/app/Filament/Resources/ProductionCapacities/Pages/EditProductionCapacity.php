<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProductionCapacities\Pages;

use App\Filament\Resources\ProductionCapacities\ProductionCapacityResource;
use App\Filament\Resources\ProductionCapacities\ReplanNotice;
use App\Models\ProductionCapacity;
use Filament\Resources\Pages\EditRecord;

final class EditProductionCapacity extends EditRecord
{
    #[\Override]
    protected static string $resource = ProductionCapacityResource::class;

    public function mount(int|string $record): void
    {
        parent::mount($record);

        $capacity = $this->getRecord();
        abort_if($capacity instanceof ProductionCapacity && ProductionCapacityResource::isExpired($capacity), 403);
    }

    protected function afterSave(): void
    {
        ReplanNotice::send();
    }
}
