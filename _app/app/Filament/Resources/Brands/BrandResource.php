<?php

declare(strict_types=1);

namespace App\Filament\Resources\Brands;

use App\Enums\PublicationStatus;
use App\Filament\Concerns\AddressesRecordsBySlug;
use App\Filament\Resources\Brands\Pages\CreateBrand;
use App\Filament\Resources\Brands\Pages\EditBrand;
use App\Filament\Resources\Brands\Pages\ListBrands;
use App\Filament\Resources\Pages\PageResource;
use App\Filament\Schemas\ContentBlocksTabs;
use App\Filament\Schemas\EnumOptions;
use App\Filament\Schemas\FormLayout;
use App\Filament\Schemas\PublicationScheduleFields;
use App\Filament\Schemas\RelatedLinksSection;
use App\Filament\Schemas\SeoSection;
use App\Filament\Support\DiscardDraftAction;
use App\Filament\Tables\Columns\MissingLanguagesColumn;
use App\Models\Brand;
use App\Models\Page;
use App\Services\Content\PageReferences;
use App\Services\Localization\Locales;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * The Our Services hub and the page of every service (sample, survey, measurement support, installation, project), edited like CMS
 * pages in every active language (docs/06-panels/blueprints/admin-brand.md, spec 083). The text, address, status and SEO
 * are saved by PageEditor; the brand card beside them (its name and its place on the hub) by BrandEditor.
 */
final class BrandResource extends Resource
{
    use AddressesRecordsBySlug;

    #[\Override]
    protected static ?string $model = Page::class;

    #[\Override]
    protected static ?string $slug = 'brand';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    public static function form(Schema $schema): Schema
    {
        return FormLayout::split($schema, [
            Callout::make(__('order_ops.content.unpublish_title'))->warning()->columnSpanFull()
                ->description(static fn (?Page $record): string => $record instanceof Page ? (string) __('order_ops.content.unpublish_effect', app(PageReferences::class)->of($record->id)) : '')
                ->visible(static fn (Get $get, ?Page $record): bool => $record instanceof Page && $record->status === PublicationStatus::Published && $get('status') !== PublicationStatus::Published->value),
            ContentBlocksTabs::card('admin.pages', 'summary'),
            SeoSection::faqSection(),
            RelatedLinksSection::make(),
            SeoSection::make()->columnSpanFull(),
        ], [
            FormLayout::aside(__('form_layout.cards.status'), [
                Select::make('status')->label(__('admin_common.status'))->required()->default('draft')->live()->options(EnumOptions::for(PublicationStatus::class))
                    // The hub is the parent of every brand page, so it is never archived.
                    ->disableOptionWhen(static fn (string $value, ?Page $record): bool => $value === PublicationStatus::Archived->value && $record?->kind === Page::KIND_BRAND_HUB),
                PublicationScheduleFields::publishAt(),
            ]),
            FormLayout::aside(__('admin.brands.card'), [
                TextInput::make('brand.name')->label(__('admin.brands.name'))->helperText(__('admin.brands.name_hint'))->required()->maxLength(100),
                TextInput::make('brand.sort_order')->label(__('admin.brands.sort_order'))->helperText(__('admin.brands.sort_order_hint'))->integer()->minValue(0)->default(0),
            ])->visible(static fn (?Page $record): bool => $record?->kind !== Page::KIND_BRAND_HUB),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->label(__('admin.pages.title_field'))->state(static fn (Page $record): string => (string) ($record->translation(app(Locales::class)->default()->code)->title ?? $record->translations->first()->title ?? '—'))
                    ->searchable(query: static fn (Builder $query, string $search): Builder => $query->whereHas('translations', static fn (Builder $translations): Builder => $translations->whereLike('title', '%'.addcslashes($search, '%_\\').'%'))),
                TextColumn::make('kind')->label(__('admin.pages.kind'))->badge()->formatStateUsing(static fn (string $state): string => (string) __('admin.brands.kinds.'.$state)),
                TextColumn::make('name')->label(__('admin.brands.name'))->state(static fn (Page $record): ?string => $record->brand?->name)->placeholder('—'),
                TextColumn::make('order')->label(__('admin.brands.sort_order'))->state(static fn (Page $record): ?int => $record->brand?->sort_order)->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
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
     * Only the hub and the service pages; the CMS pages screen lists everything else.
     *
     * @return Builder<Model>
     */
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();

        return $query->with(['translations', 'panelSlugs', 'brand'])->whereIn($query->getModel()->qualifyColumn('kind'), Page::BRAND_KINDS);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBrands::route('/'),
            'create' => CreateBrand::route('/create'),
            'edit' => EditBrand::route('/{record}/edit'),
        ];
    }

    public static function getModelLabel(): string
    {
        return __('model_labels.brand');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.brands.title');
    }

    /**
     * The form state of a service page: the page fields and the service card.
     *
     * @return array<string, mixed>
     */
    public static function stateOf(Page $page): array
    {
        $brand = $page->brand;

        return [
            ...PageResource::stateOf($page),
            'brand' => $brand instanceof Brand ? ['name' => $brand->name, 'sort_order' => $brand->sort_order] : [],
        ];
    }
}
