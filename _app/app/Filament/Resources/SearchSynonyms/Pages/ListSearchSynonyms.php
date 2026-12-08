<?php

declare(strict_types=1);

namespace App\Filament\Resources\SearchSynonyms\Pages;

use App\Filament\Resources\SearchSynonyms\SearchSynonymResource;
use App\Filament\Resources\SearchSynonyms\SynonymImportAction;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

final class ListSearchSynonyms extends ListRecords
{
    #[\Override]
    protected static string $resource = SearchSynonymResource::class;

    protected function getHeaderActions(): array
    {
        return [SynonymImportAction::make(), CreateAction::make()];
    }
}
