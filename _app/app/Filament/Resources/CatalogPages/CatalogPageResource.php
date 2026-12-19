<?php

declare(strict_types=1);

namespace App\Filament\Resources\CatalogPages;

use App\Enums\FabricEdge;
use App\Enums\PublicationStatus;
use App\Filament\Concerns\AddressesRecordsBySlug;
use App\Filament\Resources\CatalogPages\Pages\CreateCatalogPage;
use App\Filament\Resources\CatalogPages\Pages\EditCatalogPage;
use App\Filament\Resources\CatalogPages\Pages\ListCatalogPages;
use App\Filament\Resources\Pages\PageResource;
use App\Filament\Schemas\ContentBlocksTabs;
use App\Filament\Schemas\EnumOptions;
use App\Filament\Schemas\FormLayout;
use App\Filament\Schemas\PublicationScheduleFields;
use App\Filament\Schemas\RelatedLinksSection;
use App\Filament\Schemas\RichBlockFields;
use App\Filament\Schemas\SeoSection;
use App\Filament\Support\DiscardDraftAction;
use App\Filament\Tables\Columns\MissingLanguagesColumn;
use App\Models\CatalogPage;
use App\Models\CatalogSeries;
use App\Models\Page;
use App\Services\Catalog\CategoryPaths;
use App\Services\Content\CatalogPageEditor;
use App\Services\Content\PageReferences;
use App\Services\Localization\Locales;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * The catalogues hub and the page of every catalogue (pleated, honeycomb, duette), edited like CMS
 * pages in every active language (docs/06-panels/blueprints/admin-catalog-page.md, spec 085). The text, address, status and SEO
 * are saved by PageEditor; the catalogue card beside them (its fabric series, opening picture and place on the hub) by CatalogPageEditor.
 */
final class CatalogPageResource extends Resource
{
    use AddressesRecordsBySlug;

    private const int SERIES_MAX = 8;

    #[\Override]
    protected static ?string $model = Page::class;

    #[\Override]
    protected static ?string $slug = 'catalog';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    public static function form(Schema $schema): Schema
    {
        return FormLayout::split($schema, [
            Callout::make(__('order_ops.content.unpublish_title'))->warning()->columnSpanFull()
                ->description(static fn (?Page $record): string => $record instanceof Page ? (string) __('order_ops.content.unpublish_effect', app(PageReferences::class)->of($record->id)) : '')
                ->visible(static fn (Get $get, ?Page $record): bool => $record instanceof Page && $record->status === PublicationStatus::Published && $get('status') !== PublicationStatus::Published->value),
            self::seriesCard(),
            ContentBlocksTabs::card('admin.pages', 'summary'),
            SeoSection::faqSection(),
            RelatedLinksSection::make(),
            SeoSection::make()->columnSpanFull(),
        ], [
            FormLayout::aside(__('form_layout.cards.status'), [
                Select::make('status')->label(__('admin_common.status'))->required()->default('draft')->live()->options(EnumOptions::for(PublicationStatus::class))
                    // The hub is the parent of every catalog page, so it is never archived.
                    ->disableOptionWhen(static fn (string $value, ?Page $record): bool => $value === PublicationStatus::Archived->value && $record?->kind === Page::KIND_CATALOG_HUB),
                PublicationScheduleFields::publishAt(),
            ]),
            FormLayout::aside(__('admin.catalogs.card'), [
                RichBlockFields::mediaSelect('cover_media_id')->label(__('admin.catalogs.cover'))->helperText(__('admin.catalogs.cover_hint')),
                TextInput::make('catalog.sort_order')->label(__('admin.catalogs.sort_order'))->helperText(__('admin.catalogs.sort_order_hint'))->integer()->minValue(0)->default(0),
            ])->visible(static fn (?Page $record): bool => $record?->kind !== Page::KIND_CATALOG_HUB),
        ]);
    }

    /**
     * The fabric series of the catalogue in their order (blueprint "Ek: Katalog Serileri", spec 112). The fabrics themselves are read from
     * the products of the category, so there is nothing about them to type here.
     */
    private static function seriesCard(): Section
    {
        return FormLayout::card(__('admin.catalogs.series'), [
            Repeater::make('catalog.series')->hiddenLabel()->helperText(__('admin.catalogs.series_hint'))->reorderable()->maxItems(self::SERIES_MAX)->defaultItems(0)->columnSpanFull()
                ->addActionLabel(__('admin.catalogs.series_add'))
                ->itemLabel(static fn (array $state): ?string => is_numeric($state['category_id'] ?? null) ? app(CategoryPaths::class)->of((int) $state['category_id']) : null)
                ->schema([
                    Select::make('category_id')->label(__('admin.catalogs.category'))->helperText(__('admin.catalogs.category_hint'))->required()->searchable()->native(false)
                        ->options(static fn (): array => app(CategoryPaths::class)->all())->disableOptionsWhenSelectedInSiblingRepeaterItems(),
                    Select::make('edge_key')->label(__('admin.catalogs.edge'))->helperText(__('admin.catalogs.edge_hint'))->required()->native(false)->options(EnumOptions::for(FabricEdge::class))->default(FabricEdge::Pleat->value),
                    ...array_map(static fn (string $locale): TextInput => TextInput::make('lines.'.$locale)->label(__('admin.catalogs.line', ['locale' => $locale]))->maxLength(CatalogPageEditor::LINE_MAX)->columnSpanFull(), app(Locales::class)->codes()),
                ])->columns(2),
        ])->visible(static fn (?Page $record): bool => $record?->kind !== Page::KIND_CATALOG_HUB);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->label(__('admin.pages.title_field'))->state(static fn (Page $record): string => (string) ($record->translation(app(Locales::class)->default()->code)->title ?? $record->translations->first()->title ?? '—'))
                    ->searchable(query: static fn (Builder $query, string $search): Builder => $query->whereHas('translations', static fn (Builder $translations): Builder => $translations->whereLike('title', '%'.addcslashes($search, '%_\\').'%'))),
                TextColumn::make('kind')->label(__('admin.pages.kind'))->badge()->formatStateUsing(static fn (string $state): string => (string) __('admin.catalogs.kinds.'.$state)),
                TextColumn::make('order')->label(__('admin.catalogs.sort_order'))->state(static fn (Page $record): ?int => $record->catalog?->sort_order)->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                PublicationScheduleFields::statusColumn(),
                TextColumn::make('ready')->label(__('admin.pages.ready_languages'))->state(static fn (Page $record): string => $record->translations->where('is_ready', true)->pluck('locale')->sort()->implode(', ') ?: '—'),
                MissingLanguagesColumn::make(),
                TextColumn::make('updated_at')->label(__('admin.pages.updated'))->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')->label(__('admin_common.status'))->options(EnumOptions::for(PublicationStatus::class)),
            ])
            ->defaultSort('id')
            ->recordActions([EditAction::make(), DiscardDraftAction::make()]);
    }

    /**
     * Only the hub and the catalog pages; the CMS pages screen lists everything else.
     *
     * @return Builder<Model>
     */
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();

        return $query->with(['translations', 'panelSlugs', 'catalog'])->whereIn($query->getModel()->qualifyColumn('kind'), Page::CATALOG_KINDS);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCatalogPages::route('/'),
            'create' => CreateCatalogPage::route('/create'),
            'edit' => EditCatalogPage::route('/{record}/edit'),
        ];
    }

    public static function getModelLabel(): string
    {
        return __('model_labels.catalog');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.catalogs.title');
    }

    /**
     * The form state of a catalog page: the page fields and the catalog card.
     *
     * @return array<string, mixed>
     */
    public static function stateOf(Page $page): array
    {
        $catalog = $page->catalog;

        return [
            ...PageResource::stateOf($page),
            'catalog' => $catalog instanceof CatalogPage ? [
                'sort_order' => $catalog->sort_order,
                'series' => $catalog->series()->with('translations')->get()->map(static fn (CatalogSeries $series): array => [
                    'category_id' => $series->category_id, 'edge_key' => $series->edge_key->value, 'lines' => $series->translations->pluck('line', 'locale')->all(),
                ])->all(),
            ] : [],
            'cover_media_id' => $page->cover_media_id,
        ];
    }
}
