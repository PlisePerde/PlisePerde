<?php

declare(strict_types=1);

namespace App\Filament\Resources\TextOverrides\Pages;

use App\Filament\Resources\TextOverrides\TextOverrideResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

final class ListTextOverrides extends ListRecords
{
    #[\Override]
    protected static string $resource = TextOverrideResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
