<?php

declare(strict_types=1);

namespace App\Filament\Resources\UsageAreas\Pages;

use App\Filament\Resources\UsageAreas\UsageAreaResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

final class ListUsageAreas extends ListRecords
{
    #[\Override]
    protected static string $resource = UsageAreaResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
