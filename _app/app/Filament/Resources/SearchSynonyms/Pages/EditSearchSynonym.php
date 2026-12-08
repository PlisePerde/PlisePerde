<?php

declare(strict_types=1);

namespace App\Filament\Resources\SearchSynonyms\Pages;

use App\Filament\Resources\SearchSynonyms\SearchSynonymResource;
use App\Models\SearchSynonymGroup;
use App\Services\Search\SynonymGroups;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

final class EditSearchSynonym extends EditRecord
{
    #[\Override]
    protected static string $resource = SearchSynonymResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $group = $this->getRecord();
        assert($group instanceof SearchSynonymGroup);

        $groups = app(SynonymGroups::class);

        return $data + ['terms' => $groups->terms($group), 'source_term' => $groups->sourceTerm($group)];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        assert($record instanceof SearchSynonymGroup);

        app(SynonymGroups::class)->update($record, $data, auth()->user());

        return $record->refresh();
    }
}
