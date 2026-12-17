<?php

declare(strict_types=1);

namespace App\Filament\Resources\CorporatePages\RelationManagers;

use App\Enums\CorporatePageKey;
use App\Filament\Schemas\FormLayout;
use App\Filament\Schemas\LibraryGallery;
use App\Filament\Schemas\TranslationTabs;
use App\Filament\Tables\Columns\MissingLanguagesColumn;
use App\Models\GalleryGroup;
use App\Models\Page;
use App\Services\Content\GalleryGroupWriter;
use App\Services\Localization\Locales;
use App\Services\Media\ReadableFolders;
use App\Services\Media\SeoFileName;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * The picture groups of the gallery page (spec 095, docs/06-panels/blueprints/admin-gallery-groups.md): name per language,
 * visibility, order and the pictures, chosen from the media library. Shown only on the gallery page; managing them needs the right
 * to edit the page (GalleryGroupPolicy).
 */
final class GalleryGroupsRelationManager extends RelationManager
{
    #[\Override]
    protected static string $relationship = 'galleryGroups';

    /** The pages that hold groups: the gallery's photo groups and the References page's logo groups (spec 098, ADR-0823). */
    private const array PAGES = [CorporatePageKey::Gallery, CorporatePageKey::References];

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return $ownerRecord instanceof Page
            && in_array($ownerRecord->corporate?->corporate_key, self::PAGES, true)
            && parent::canViewForRecord($ownerRecord, $pageClass);
    }

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return self::holdsLogos($ownerRecord) ? __('admin.corporate.references.title') : __('admin.corporate.gallery.title');
    }

    public function form(Schema $schema): Schema
    {
        return FormLayout::single($schema, [
            FormLayout::card(__('form_layout.cards.general'), [
                Toggle::make('is_visible')->label(__('admin.corporate.gallery.is_visible'))->default(true),
                LibraryGallery::make('pictures')
                    ->label(self::holdsLogos($this->getOwnerRecord()) ? __('admin.corporate.references.logos') : __('admin.corporate.gallery.pictures'))
                    ->helperText(self::holdsLogos($this->getOwnerRecord()) ? __('admin.corporate.references.logos_hint') : __('admin.corporate.gallery.pictures_hint'))
                    ->collection(GalleryGroup::PICTURES_COLLECTION)->maxFiles(config()->integer('uploads.gallery_group_max_files'))->columnSpanFull()
                    // A photo is stored under the group's name and the next free number (plise-perde-1.webp), never the camera's name (ICR-39);
                    // a logo keeps its library name, the brand (hunter-douglas.webp).
                    ->fileNameUsing(fn (Media $source, Get $get): string => app(ReadableFolders::class)->numberedName(
                        GalleryGroup::class,
                        GalleryGroup::PICTURES_COLLECTION,
                        self::holdsLogos($this->getOwnerRecord())
                            ? pathinfo($source->file_name, PATHINFO_FILENAME)
                            : pathinfo(app(SeoFileName::class)->make((string) $get('translations.'.app(Locales::class)->default()->code.'.name'), 'webp'), PATHINFO_FILENAME),
                        pathinfo($source->file_name, PATHINFO_EXTENSION) ?: 'webp',
                    )),
            ]),
            TranslationTabs::card(static fn (string $prefix): array => [
                TextInput::make($prefix.'.name')->label(__('admin.corporate.gallery.name'))->maxLength(120),
            ], requiresMainName: true),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modelLabel((string) __('model_labels.relation.gallery_group.one'))
            ->pluralModelLabel((string) __('model_labels.relation.gallery_group.many'))
            ->columns([
                ImageColumn::make('cover')->label(__('admin.corporate.gallery.cover'))->square()->imageHeight(40)->disabledClick()
                    ->state(static function (GalleryGroup $record): ?string {
                        $cover = $record->getFirstMedia(GalleryGroup::PICTURES_COLLECTION);

                        // A full address: ImageColumn reads a relative one as a path on its own disk (as the media screen's column does).
                        return $cover?->hasGeneratedConversion('thumbnail') === true ? url($cover->getUrl('thumbnail')) : null;
                    })
                    ->extraImgAttributes(static fn (GalleryGroup $record): array => ['alt' => self::nameOf($record)]),
                TextColumn::make('name')->label(__('admin.corporate.gallery.name'))->state(static fn (GalleryGroup $record): string => self::nameOf($record)),
                TextColumn::make('picture_count')->label(__('admin.corporate.gallery.picture_count'))->numeric()
                    ->state(static fn (GalleryGroup $record): int => $record->getMedia(GalleryGroup::PICTURES_COLLECTION)->count()),
                MissingLanguagesColumn::make(),
                // An inline switch checks no policy by itself (Filament security docs), so it is locked for whoever may not edit the page.
                ToggleColumn::make('is_visible')->label(__('admin.corporate.gallery.is_visible'))
                    ->disabled(static fn (GalleryGroup $record): bool => ! (bool) Auth::user()?->can('update', $record)),
            ])
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->paginated(false)
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->with(['translations', 'media']))
            ->headerActions([
                CreateAction::make()
                    ->using(function (array $data): Model {
                        $translations = is_array($data['translations'] ?? null) ? $data['translations'] : [];
                        unset($data['translations']);

                        $page = $this->getOwnerRecord();
                        assert($page instanceof Page);

                        return app(GalleryGroupWriter::class)->create($page, $data, $translations);
                    }),
            ])
            ->recordActions([
                EditAction::make()
                    ->mutateRecordDataUsing(static function (array $data, Model $record): array {
                        $data['translations'] = $record instanceof GalleryGroup ? app(GalleryGroupWriter::class)->translationsOf($record) : [];

                        return $data;
                    })
                    ->using(static function (Model $record, array $data): Model {
                        $translations = is_array($data['translations'] ?? null) ? $data['translations'] : [];
                        unset($data['translations']);

                        assert($record instanceof GalleryGroup);
                        app(GalleryGroupWriter::class)->update($record, $data, $translations);

                        return $record;
                    }),
                DeleteAction::make(),
            ]);
    }

    /** A logo group keeps each logo's own file name (the brand); a photo group names its pictures after the group. */
    private static function holdsLogos(Model $page): bool
    {
        return $page instanceof Page && $page->corporate?->corporate_key === CorporatePageKey::References;
    }

    private static function nameOf(GalleryGroup $record): string
    {
        return (string) $record->translated('name', app(Locales::class)->default()->code);
    }
}
