<?php

declare(strict_types=1);

namespace App\Filament\Resources\MediaFiles\Pages;

use App\Filament\Concerns\KeepsFiltersOutOfTheAddress;
use App\Filament\Resources\MediaFiles\Actions\MediaFolderActions;
use App\Filament\Resources\MediaFiles\Actions\MediaUploadAction;
use App\Filament\Resources\MediaFiles\MediaFileResource;
use App\Filament\Resources\MediaFiles\MediaFolderBrowser;
use App\Models\MediaFolder;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Session;
use Livewire\Attributes\Url;

final class ListMediaFiles extends ListRecords
{
    use KeepsFiltersOutOfTheAddress;

    #[\Override]
    protected static string $resource = MediaFileResource::class;

    public const string GRID = 'grid';

    public const string LIST = 'list';

    /** The chosen view survives a reload through the address (ICR-43). */
    #[Url]
    public string $libraryView = self::GRID;

    /** The open folder; kept in the session, because an id never goes into the address (URL-11). */
    #[Session]
    public ?int $folderId = null;

    public function mount(): void
    {
        parent::mount();

        if ($this->folderId !== null && ! MediaFolder::query()->whereKey($this->folderId)->exists()) {
            $this->folderId = null;
        }
    }

    public function openFolder(?int $folderId): void
    {
        abort_unless(MediaFileResource::canViewAny(), 403);
        $this->folderId = $folderId === null ? null : MediaFolder::query()->findOrFail($folderId)->id;
        $this->deselectAllTableRecords();
        $this->resetPage();
    }

    #[\Override]
    public function content(Schema $schema): Schema
    {
        return $schema->components([MediaFolderBrowser::section(), EmbeddedTable::make()]);
    }

    /**
     * Whether the editor is looking for files across all folders rather than browsing them.
     */
    public function isSearchingEverywhere(): bool
    {
        $filters = (array) $this->tableFilters;

        return filled($this->tableSearch)
            || array_any(['folder_id', 'locale', 'tag', 'missing_alt'], static fn (string $name): bool => filled($filters[$name]['value'] ?? null))
            || (bool) ($filters['unused']['isActive'] ?? false) || (bool) ($filters['archived']['value'] ?? false) || (bool) ($filters['trashed']['value'] ?? false);
    }

    protected function getHeaderActions(): array
    {
        return [MediaUploadAction::make()->fillForm(fn (): array => ['folder_id' => $this->folderId]), MediaUploadAction::makeVideo()->fillForm(fn (): array => ['folder_id' => $this->folderId]), $this->layoutAction(), ...MediaFolderActions::all()];
    }

    private function layoutAction(): Action
    {
        return Action::make('toggleLayout')
            ->visible(static fn (): bool => MediaFileResource::canViewAny())
            ->label(fn (): string => (string) __($this->libraryView === self::LIST ? 'media_admin.show_grid' : 'media_admin.show_list'))
            ->icon(fn (): Heroicon => $this->libraryView === self::LIST ? Heroicon::OutlinedSquares2x2 : Heroicon::OutlinedListBullet)
            ->color('gray')
            ->action(function (): void {
                $this->libraryView = $this->libraryView === self::LIST ? self::GRID : self::LIST;
                $this->resetTable();
            });
    }
}
