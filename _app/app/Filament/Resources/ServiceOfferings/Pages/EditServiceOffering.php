<?php

declare(strict_types=1);

namespace App\Filament\Resources\ServiceOfferings\Pages;

use App\Filament\Concerns\RefreshesAddressAfterSave;
use App\Filament\Concerns\RestoresContentRevisions;
use App\Filament\Concerns\SavesContentRecord;
use App\Filament\Concerns\SavesSeoMetadata;
use App\Filament\Resources\ServiceOfferings\ServiceOfferingResource;
use App\Filament\Support\ContentPreviewActions;
use App\Filament\Support\DiscardDraftAction;
use App\Models\Page;
use App\Models\User;
use App\Services\Content\ContentStamp;
use App\Services\Content\ServiceOfferingEditor;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Locked;

final class EditServiceOffering extends EditRecord
{
    use RefreshesAddressAfterSave;
    use RestoresContentRevisions;
    use SavesContentRecord;
    use SavesSeoMetadata;

    #[\Override]
    protected static string $resource = ServiceOfferingResource::class;

    /** The content as this editor opened it. */
    #[Locked]
    public string $seenVersion = '';

    protected function afterFill(): void
    {
        $page = $this->getRecord();
        assert($page instanceof Page);
        $this->seenVersion = app(ContentStamp::class)->of($page);
    }

    protected function getHeaderActions(): array
    {
        return [...ContentPreviewActions::make(), $this->revisionHistory(), DiscardDraftAction::make()];
    }

    protected function afterSave(): void
    {
        $this->persistSeoMetadata();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $page = $this->getRecord();
        assert($page instanceof Page);

        return ServiceOfferingResource::stateOf($page);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        assert($record instanceof Page);

        return $this->saveContent($record, $data);
    }

    protected function persistContent(?Model $record, array $data, User $actor): Model
    {
        assert($record instanceof Page);

        $saved = app(ServiceOfferingEditor::class)->save($record, $data, $actor, $this->seenVersion !== '' ? $this->seenVersion : null);
        $this->seenVersion = app(ContentStamp::class)->of($saved);

        return $saved;
    }

    protected function contentLabelGroup(): string
    {
        return 'admin.pages';
    }
}
