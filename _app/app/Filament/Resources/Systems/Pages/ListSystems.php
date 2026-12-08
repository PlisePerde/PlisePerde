<?php

declare(strict_types=1);

namespace App\Filament\Resources\Systems\Pages;

use App\Filament\Resources\Systems\SystemResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

final class ListSystems extends ListRecords
{
    #[\Override]
    protected static string $resource = SystemResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
