<?php

declare(strict_types=1);

namespace App\Filament\Resources\SearchSynonyms\Pages;

use App\Filament\Resources\SearchSynonyms\SearchSynonymResource;
use App\Services\Search\SynonymGroups;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

final class CreateSearchSynonym extends CreateRecord
{
    #[\Override]
    protected static string $resource = SearchSynonymResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        return app(SynonymGroups::class)->create($data, auth()->user());
    }
}
