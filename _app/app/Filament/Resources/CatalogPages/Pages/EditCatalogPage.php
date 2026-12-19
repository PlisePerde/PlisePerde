<?php

declare(strict_types=1);

namespace App\Filament\Resources\CatalogPages\Pages;

use App\Filament\Concerns\RefreshesAddressAfterSave;
use App\Filament\Concerns\RestoresContentRevisions;
use App\Filament\Concerns\SavesContentRecord;
use App\Filament\Concerns\SavesSeoMetadata;
use App\Filament\Resources\CatalogPages\CatalogPageResource;
use App\Filament\Support\ContentPreviewActions;
use App\Filament\Support\DiscardDraftAction;
use App\Models\Page;
use App\Models\User;
use App\Services\Content\CatalogBook;
use App\Services\Content\CatalogPageEditor;
use App\Services\Content\CatalogPages;
use App\Services\Content\ContentStamp;
use App\Services\Localization\Locales;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Locked;

final class EditCatalogPage extends EditRecord
{
    use RefreshesAddressAfterSave;
    use RestoresContentRevisions;
    use SavesContentRecord;
    use SavesSeoMetadata;

    #[\Override]
    protected static string $resource = CatalogPageResource::class;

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
        return [...ContentPreviewActions::make(), $this->openPdf(), $this->revisionHistory(), DiscardDraftAction::make()];
    }

    /** The printed catalogue of a published page in the shop's default language; it follows the saved fabrics by itself. */
    private function openPdf(): Action
    {
        $address = static function (Page $record): ?string {
            $locale = app(Locales::class)->default()->code;
            $catalog = app(CatalogPages::class)->published($locale)->firstWhere('page_id', $record->id);

            return $catalog === null ? null : (app(CatalogBook::class)->for($catalog, $locale)['pdfPath'] ?? null);
        };

        return Action::make('openPdf')->label(__('admin.catalogs.open_pdf'))->icon(Heroicon::OutlinedDocumentArrowDown)->color('gray')
            ->url(static fn (Page $record): ?string => $address($record), shouldOpenInNewTab: true)->visible(static fn (Page $record): bool => $address($record) !== null);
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

        return CatalogPageResource::stateOf($page);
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

        $saved = app(CatalogPageEditor::class)->save($record, $data, $actor, $this->seenVersion !== '' ? $this->seenVersion : null);
        $this->seenVersion = app(ContentStamp::class)->of($saved);

        return $saved;
    }

    protected function contentLabelGroup(): string
    {
        return 'admin.pages';
    }
}
