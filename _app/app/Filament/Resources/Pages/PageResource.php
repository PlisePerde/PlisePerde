<?php

declare(strict_types=1);

namespace App\Filament\Resources\Pages;

use App\Enums\InfoPageKey;
use App\Enums\PublicationStatus;
use App\Filament\Concerns\AddressesRecordsBySlug;
use App\Filament\Resources\BlogCategories\BlogCategoryResource;
use App\Filament\Resources\Brands\BrandResource;
use App\Filament\Resources\CatalogPages\CatalogPageResource;
use App\Filament\Resources\Comparisons\ComparisonResource;
use App\Filament\Resources\CorporatePages\ChildSafetyPageResource;
use App\Filament\Resources\CorporatePages\CorporatePageResource;
use App\Filament\Resources\InfoPages\InfoPageResource;
use App\Filament\Resources\Mountings\MountingResource;
use App\Filament\Resources\Pages\Actions\PageCopyAction;
use App\Filament\Resources\Pages\Pages\CreatePage;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Filament\Resources\Pages\Pages\ListPages;
use App\Filament\Resources\ServiceOfferings\ServiceOfferingResource;
use App\Filament\Resources\ServiceRegions\ServiceRegionResource;
use App\Filament\Resources\Systems\SystemResource;
use App\Filament\Resources\UsageAreas\UsageAreaResource;
use App\Filament\Schemas\ContentBlocksState;
use App\Filament\Schemas\ContentBlocksTabs;
use App\Filament\Schemas\EnumOptions;
use App\Filament\Schemas\FormLayout;
use App\Filament\Schemas\PublicationScheduleFields;
use App\Filament\Schemas\RelatedLinksSection;
use App\Filament\Schemas\SeoSection;
use App\Filament\Support\DiscardDraftAction;
use App\Filament\Tables\Columns\MissingLanguagesColumn;
use App\Models\InfoPage;
use App\Models\Page;
use App\Services\Content\FaqItems;
use App\Services\Content\PageEditor;
use App\Services\Content\PageReferences;
use App\Services\Legal\LegalGroupMembers;
use App\Services\Localization\Locales;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Eloquent\Model;

/**
 * CMS pages with one tab per active language (docs/06-panels/blueprints/admin-page.md). The page, its texts and its
 * addresses are saved together by PageEditor; the block types are fixed by PageBlocks.
 */
final class PageResource extends Resource
{
    use AddressesRecordsBySlug {
        getUrl as private urlBySlug;
    }

    #[\Override]
    protected static ?string $model = Page::class;

    #[\Override]
    protected static ?string $slug = 'page';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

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
                Select::make('status')->label(__('admin_common.status'))->required()->default('draft')->live()->options(EnumOptions::for(PublicationStatus::class)),
                PublicationScheduleFields::publishAt(),
            ]),
            FormLayout::aside(__('form_layout.cards.details'), [
                Select::make('kind')->label(__('admin.pages.kind'))->required()->default('standard')->options(collect(PageEditor::KINDS)->mapWithKeys(static fn (string $kind): array => [$kind => (string) __('admin.pages.kinds.'.$kind)])->all())
                    ->disabled(static fn (?Page $record): bool => $record instanceof Page)->dehydrated(static fn (?Page $record): bool => ! $record instanceof Page),
                Select::make('template_key')->label(__('content_schedule.special_use'))->helperText(__('content_schedule.special_use_hint'))->required()->default(Page::TEMPLATE_DEFAULT)
                    ->options(collect(Page::TEMPLATES)->mapWithKeys(static fn (string $template): array => [$template => (string) __('content_schedule.templates.'.$template)])->all()),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->label(__('admin.pages.title_field'))->state(static fn (Page $record): string => (string) ($record->translation(app(Locales::class)->default()->code)->title ?? $record->translations->first()->title ?? '—'))
                    ->searchable(query: static fn (Builder $query, string $search): Builder => $query->whereHas('translations', static fn (Builder $translations): Builder => $translations->whereLike('title', '%'.addcslashes($search, '%_\\').'%'))),
                TextColumn::make('kind')->label(__('admin.pages.kind'))->badge()->formatStateUsing(static fn (string $state): string => (string) __('admin.pages.kinds.'.$state)),
                PublicationScheduleFields::statusColumn(),
                TextColumn::make('ready')->label(__('admin.pages.ready_languages'))->state(static fn (Page $record): string => $record->translations->where('is_ready', true)->pluck('locale')->sort()->implode(', ') ?: '—'),
                MissingLanguagesColumn::make(),
                TextColumn::make('updated_at')->label(__('admin.pages.updated'))->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('updated_at', 'desc')
            ->filters([
                SelectFilter::make('kind')->label(__('admin.pages.kind'))->options(collect(PageEditor::KINDS)->mapWithKeys(static fn (string $kind): array => [$kind => (string) __('admin.pages.kinds.'.$kind)])->all()),
                SelectFilter::make('status')->label(__('admin_common.status'))->options(EnumOptions::for(PublicationStatus::class)),
            ])
            ->recordActions([EditAction::make(), PageCopyAction::make(), DiscardDraftAction::make()]);
    }

    /**
     * The home page has its own screen (admin-home-page.md) and is not listed among the CMS pages.
     *
     * @return EloquentBuilder<Model>
     */
    public static function getEloquentQuery(): EloquentBuilder
    {
        $query = parent::getEloquentQuery();

        return $query->with(['translations', 'panelSlugs'])->whereNotIn($query->getModel()->qualifyColumn('kind'), [Page::KIND_HOME, ...Page::SYSTEM_KINDS, ...Page::COMPARISON_KINDS, ...Page::SERVICE_REGION_KINDS, ...Page::USAGE_AREA_KINDS, ...Page::SERVICE_OFFERING_KINDS, ...Page::BRAND_KINDS, ...Page::BLOG_CATEGORY_KINDS, ...Page::MOUNTING_KINDS, ...Page::CATALOG_KINDS, ...Page::CORPORATE_KINDS, ...Page::INFO_KINDS])->whereDoesntHave('info');
    }

    /**
     * The systems, the comparisons, the service regions and the usage areas are edited on their own screens, so a link to one of their pages from anywhere (media use,
     * SEO findings, address reports) opens that screen.
     *
     * @param  array<string, mixed>  $parameters
     */
    public static function getUrl(?string $name = null, array $parameters = [], bool $isAbsolute = true, ?string $panel = null, ?Model $tenant = null, bool $shouldGuessMissingParameters = false, ?string $configuration = null): string
    {
        $record = $parameters['record'] ?? null;

        if ($record instanceof Page && in_array($record->kind, Page::SYSTEM_KINDS, true)) {
            return SystemResource::getUrl($name, $parameters, $isAbsolute, $panel, $tenant, $shouldGuessMissingParameters, $configuration);
        }

        if ($record instanceof Page && in_array($record->kind, Page::SERVICE_REGION_KINDS, true)) {
            return ServiceRegionResource::getUrl($name, $parameters, $isAbsolute, $panel, $tenant, $shouldGuessMissingParameters, $configuration);
        }

        if ($record instanceof Page && in_array($record->kind, Page::USAGE_AREA_KINDS, true)) {
            return UsageAreaResource::getUrl($name, $parameters, $isAbsolute, $panel, $tenant, $shouldGuessMissingParameters, $configuration);
        }

        if ($record instanceof Page && in_array($record->kind, [...Page::INFO_KINDS, FaqItems::PAGE_KIND], true)) {
            $key = InfoPage::query()->where('page_id', $record->id)->first()?->info_key;

            if ($key instanceof InfoPageKey) {
                return InfoPageResource::forKey($key)::getUrl($name, $parameters, $isAbsolute, $panel, $tenant, $shouldGuessMissingParameters, $configuration);
            }
        }

        if ($record instanceof Page && in_array($record->kind, Page::CORPORATE_KINDS, true)) {
            if (in_array($record->id, LegalGroupMembers::idsOf(LegalGroupMembers::pageKeys()), true)) {
                return ChildSafetyPageResource::getUrl($name, $parameters, $isAbsolute, $panel, $tenant, $shouldGuessMissingParameters, $configuration);
            }

            return CorporatePageResource::getUrl($name, $parameters, $isAbsolute, $panel, $tenant, $shouldGuessMissingParameters, $configuration);
        }

        if ($record instanceof Page && in_array($record->kind, Page::CATALOG_KINDS, true)) {
            return CatalogPageResource::getUrl($name, $parameters, $isAbsolute, $panel, $tenant, $shouldGuessMissingParameters, $configuration);
        }

        if ($record instanceof Page && in_array($record->kind, Page::MOUNTING_KINDS, true)) {
            return MountingResource::getUrl($name, $parameters, $isAbsolute, $panel, $tenant, $shouldGuessMissingParameters, $configuration);
        }

        if ($record instanceof Page && in_array($record->kind, Page::BRAND_KINDS, true)) {
            return BrandResource::getUrl($name, $parameters, $isAbsolute, $panel, $tenant, $shouldGuessMissingParameters, $configuration);
        }

        if ($record instanceof Page && in_array($record->kind, Page::BLOG_CATEGORY_KINDS, true)) {
            return BlogCategoryResource::getUrl($name, $parameters, $isAbsolute, $panel, $tenant, $shouldGuessMissingParameters, $configuration);
        }

        if ($record instanceof Page && in_array($record->kind, Page::SERVICE_OFFERING_KINDS, true)) {
            return ServiceOfferingResource::getUrl($name, $parameters, $isAbsolute, $panel, $tenant, $shouldGuessMissingParameters, $configuration);
        }

        if ($record instanceof Page && in_array($record->kind, Page::COMPARISON_KINDS, true)) {
            return ComparisonResource::getUrl($name, $parameters, $isAbsolute, $panel, $tenant, $shouldGuessMissingParameters, $configuration);
        }

        return self::urlBySlug($name, $parameters, $isAbsolute, $panel, $tenant, $shouldGuessMissingParameters, $configuration);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPages::route('/'),
            'create' => CreatePage::route('/create'),
            'edit' => EditPage::route('/{record}/edit'),
        ];
    }

    public static function getModelLabel(): string
    {
        return __('model_labels.page');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.pages.title');
    }

    /**
     * The state the edit form starts from: the texts, blocks and addresses of every language.
     *
     * @return array<string, mixed>
     */
    public static function stateOf(Page $page): array
    {
        return ['kind' => $page->kind, 'template_key' => $page->template_key, 'status' => $page->status->value, 'publish_at' => $page->publish_at?->toDateTimeString(), 'translations' => ContentBlocksState::of($page, $page->translations, 'summary')];
    }
}
