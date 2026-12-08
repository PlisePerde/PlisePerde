<?php

declare(strict_types=1);

namespace App\Filament\Resources\InfoPages;

use App\Enums\InfoPageKey;
use App\Enums\PublicationStatus;
use App\Filament\Concerns\AddressesRecordsBySlug;
use App\Filament\Resources\Pages\PageResource;
use App\Filament\Schemas\ContentBlocksTabs;
use App\Filament\Schemas\EnumOptions;
use App\Filament\Schemas\FormLayout;
use App\Filament\Schemas\PublicationScheduleFields;
use App\Filament\Schemas\RelatedLinksSection;
use App\Filament\Schemas\SeoSection;
use App\Models\InfoPage;
use App\Models\Page;
use App\Services\Content\PageReferences;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * One of the eight single information pages (docs/06-panels/blueprints/admin-info-pages.md, spec 087). Each page has its own menu entry
 * that opens its edit form at once: there is no list, because there is exactly one page per key. The eight screens differ only by key,
 * so a screen is a few lines that name the key, its slug and its edit page.
 */
abstract class InfoPageResource extends Resource
{
    use AddressesRecordsBySlug {
        AddressesRecordsBySlug::getUrl as protected addressedUrl;
    }

    #[\Override]
    protected static ?string $model = Page::class;

    abstract public static function key(): InfoPageKey;

    abstract protected static function icon(): BackedEnum;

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
                // The page is the only one of its subject, so it is never archived; unpublish it instead.
                Select::make('status')->label(__('admin_common.status'))->required()->default('draft')->live()->options(EnumOptions::for(PublicationStatus::class))
                    ->disableOptionWhen(static fn (string $value): bool => $value === PublicationStatus::Archived->value),
                PublicationScheduleFields::publishAt(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([]);
    }

    /**
     * Only the page of this key.
     *
     * @return Builder<Model>
     */
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();

        return $query->with(['translations', 'panelSlugs'])->whereIn($query->getModel()->qualifyColumn('id'), InfoPage::query()->where('info_key', static::key()->value)->select('page_id'));
    }

    public static function canCreate(): bool
    {
        return false;
    }

    /**
     * The screen has no list, but its menu entry is the "index" of the screen: it is built from this page and `getUrl` sends it to the edit form.
     */
    public static function hasPage(string $page): bool
    {
        return $page === 'index' || parent::hasPage($page);
    }

    public static function getNavigationLabel(): string
    {
        return static::key()->getLabel();
    }

    public static function getModelLabel(): string
    {
        return (string) __('admin.info_pages.page_label', ['name' => static::key()->getLabel()]);
    }

    public static function getPluralModelLabel(): string
    {
        return static::key()->getLabel();
    }

    public static function getNavigationIcon(): string|BackedEnum|null
    {
        return static::icon();
    }

    /**
     * The screen of a key.
     *
     * @return class-string<self>
     */
    public static function forKey(InfoPageKey $key): string
    {
        return match ($key) {
            InfoPageKey::Faq => FaqInfoPageResource::class,
            InfoPageKey::Features => FeaturesInfoPageResource::class,
            InfoPageKey::PriceCalculator => PriceCalculatorInfoPageResource::class,
            InfoPageKey::Prices => PricesInfoPageResource::class,
            InfoPageKey::Colours => ColoursInfoPageResource::class,
            InfoPageKey::Varieties => VarietiesInfoPageResource::class,
            InfoPageKey::Models => ModelsInfoPageResource::class,
            InfoPageKey::Reviews => ReviewsInfoPageResource::class,
        };
    }

    /**
     * The page of this key; null while the seeder has not created it.
     */
    public static function page(): ?Page
    {
        $page = static::getEloquentQuery()->first();

        return $page instanceof Page ? $page : null;
    }

    /**
     * The menu entry and every link to the screen go straight to the one page's edit form; with no page yet they fall back to the Pages screen.
     *
     * @param  array<string, mixed>  $parameters
     */
    public static function getUrl(?string $name = null, array $parameters = [], bool $isAbsolute = true, ?string $panel = null, ?Model $tenant = null, bool $shouldGuessMissingParameters = false, ?string $configuration = null): string
    {
        if ($name === null || $name === 'index') {
            $page = static::page();

            return $page instanceof Page
                ? static::addressedUrl('edit', ['record' => $page], $isAbsolute, $panel, $tenant, $shouldGuessMissingParameters, $configuration)
                : PageResource::getUrl('index', [], $isAbsolute, $panel, $tenant, $shouldGuessMissingParameters, $configuration);
        }

        return static::addressedUrl($name, $parameters, $isAbsolute, $panel, $tenant, $shouldGuessMissingParameters, $configuration);
    }

    /**
     * The form state of the page.
     *
     * @return array<string, mixed>
     */
    public static function stateOf(Page $page): array
    {
        return PageResource::stateOf($page);
    }

    protected static function defaultIcon(): BackedEnum
    {
        return Heroicon::OutlinedDocumentText;
    }
}
