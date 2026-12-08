<?php

declare(strict_types=1);

namespace App\Filament\Resources\Locales\Pages;

use App\Filament\Resources\Locales\LocaleResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

final class ListLocales extends ListRecords
{
    #[\Override]
    protected static string $resource = LocaleResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
