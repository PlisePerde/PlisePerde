<?php

declare(strict_types=1);

namespace App\Filament\Resources\Categories\Schemas;

use App\Enums\PublicationStatus;
use App\Filament\Pages\MerchantCenter;
use App\Filament\Resources\Categories\CategoryUnpublishFields;
use App\Filament\Schemas\EnumOptions;
use App\Filament\Schemas\FormLayout;
use App\Filament\Schemas\PublicImageUpload;
use App\Filament\Schemas\RelatedLinksSection;
use App\Filament\Schemas\RichTextField;
use App\Filament\Schemas\SeoSection;
use App\Filament\Schemas\TranslationReviewFields;
use App\Filament\Schemas\TranslationTabs;
use App\Models\Category;
use App\Services\Catalog\CategoryPaths;
use App\Services\Catalog\Listing\CategoryFilterPlan;
use App\Services\Localization\Locales;
use App\Services\Media\SeoFileName;
use App\Services\Settings\Structured\ListingFiltersField;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

final class CategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return FormLayout::split($schema, [
            FormLayout::card(__('form_layout.cards.general'), [
                Select::make('parent_id')
                    ->label(__('admin.catalog.parent'))
                    ->searchable()
                    ->getSearchResultsUsing(fn (string $search, ?Category $record): array => self::parentOptions($search, $record))
                    ->getOptionLabelUsing(fn (mixed $value): ?string => self::nameOf($value))
                    ->nullable(),
                TextInput::make('sort_order')->label(__('admin.catalog.sort_order'))->integer()->minValue(0)->default(0)->required(),
                Toggle::make('show_in_menus')->label(__('admin.catalog.show_in_menus'))->helperText(__('admin.catalog.show_in_menus_hint'))->default(true),
                Select::make('google_product_category_id')
                    ->label(__('seo_extra.google_category'))
                    ->helperText(__('seo_extra.google_category_hint'))
                    ->options(self::googleCategories())
                    ->searchable()
                    ->nullable()
                                    // The same permission as the Merchant Center screen (merchant-center.md §4).
                    ->disabled(static fn (): bool => ! MerchantCenter::canAccess())
                    ->columnSpanFull(),
            ]),
            TranslationTabs::card(static fn (string $prefix, string $locale): array => [
                TextInput::make($prefix.'.name')->label(__('admin.catalog.name'))->maxLength(255),
                TextInput::make($prefix.'.tile_title')->label(__('admin.catalog.tile_title'))->helperText(__('admin.catalog.tile_title_hint'))->maxLength(120),
                TextInput::make($prefix.'.header_title')->label(__('admin.catalog.header_title'))->helperText(__('admin.catalog.header_title_hint'))->maxLength(60),
                RichTextField::make($prefix.'.description')->label(__('admin.catalog.description')),
                RichTextField::make($prefix.'.lower_text')->label(__('wizard_details.lower_text'))->helperText(__('wizard_details.lower_text_hint'))->maxLength(20000),
                ...TranslationReviewFields::make($prefix, $locale),
            ], withSlug: true, requiresMainName: true),
            FormLayout::card(__('form_layout.cards.filters'), [
                // An empty card is not an empty panel: the storefront draws the general setup, so the card names it (AGENTS rule 14).
                Text::make(static fn (): string => (string) __('admin.catalog.filters_general', ['groups' => self::generalFilterNames()]))
                    ->visible(static fn (Get $get): bool => array_filter((array) $get('filters')) === [])
                    ->columnSpanFull(),
                Repeater::make('filters')
                    ->relationship()
                    ->orderColumn('sort_order')
                    ->reorderableWithButtons()
                    ->defaultItems(0)
                    ->live()
                    ->label(__('admin.catalog.filters'))
                    ->hiddenLabel()
                    ->addActionLabel(__('admin.catalog.filter_add'))
                    ->itemLabel(static fn (array $state): ?string => self::filterOptions()[(string) ($state['filter_key'] ?? '')] ?? null)
                    ->schema([
                        Select::make('filter_key')
                            ->label(__('admin.catalog.filter_key'))
                            ->options(self::filterOptions())
                            ->required()
                            ->live()
                            ->distinct()
                            ->disableOptionsWhenSelectedInSiblingRepeaterItems(),
                        Toggle::make('is_open_by_default')->label(__('admin.catalog.filter_open'))->default(true),
                    ])
                    ->columns(2)->columnSpanFull(),
            ])->description(__('admin.catalog.filters_hint'))->collapsed(),
            SeoSection::faqSection(),
            RelatedLinksSection::make(),
            SeoSection::make(),
        ], [
            FormLayout::aside(__('form_layout.cards.status'), [
                Select::make('status')
                    ->label(__('admin.catalog.status_label'))
                    ->options(EnumOptions::for(PublicationStatus::class))
                    ->default(PublicationStatus::Draft->value)
                    ->live()
                    ->required(),
                ...CategoryUnpublishFields::make(),
                // Where the address of an archived category goes (AF-03); without a target it answers 410.
                Select::make('redirect_category_id')
                    ->label(__('order_ops.catalog.redirect_category'))
                    ->helperText(__('order_ops.catalog.redirect_category_hint'))
                    ->searchable()
                    ->options(fn (?Category $record): array => self::redirectOptions('', $record))
                    ->getSearchResultsUsing(fn (string $search, ?Category $record): array => self::redirectOptions($search, $record))
                    ->getOptionLabelUsing(fn (mixed $value): ?string => self::nameOf($value))
                    ->nullable()
                    ->notIn(static fn (?Category $record): array => $record instanceof Category ? [$record->id] : [])
                    ->visible(static fn (Get $get): bool => PublicationStatus::tryFrom((string) ($get('status') instanceof PublicationStatus ? $get('status')->value : $get('status'))) === PublicationStatus::Archived)
                    ->dehydratedWhenHidden()
                    ->dehydrateStateUsing(static fn (mixed $state, Get $get): mixed => PublicationStatus::tryFrom((string) ($get('status') instanceof PublicationStatus ? $get('status')->value : $get('status'))) === PublicationStatus::Archived ? $state : null),
            ]),
            FormLayout::aside(__('form_layout.cards.images'), [
                PublicImageUpload::apply(SpatieMediaLibraryFileUpload::make('cover')->label(__('category_cover.label'))->helperText(__('category_cover.hint'))->collection(Category::COVER_COLLECTION))
                    ->getUploadedFileNameForStorageUsing(static fn (TemporaryUploadedFile $file, Get $get): string => app(SeoFileName::class)->make((string) $get('translations.'.app(Locales::class)->default()->code.'.name'), $file->guessExtension() ?? 'webp'))
                    ->columnSpanFull(),
            ]),
        ]);
    }

    /**
     * The filter groups a category can show (LST-19), labelled as the storefront labels them.
     *
     * @return array<string, string>
     */
    private static function filterOptions(): array
    {
        return ListingFiltersField::options();
    }

    /**
     * The groups of the general setup the storefront draws now, by name and in order.
     */
    private static function generalFilterNames(): string
    {
        $names = self::filterOptions();

        return implode(', ', array_map(static fn (array $row): string => $names[$row['key']] ?? $row['key'], app(CategoryFilterPlan::class)->defaultPlan()));
    }

    /**
     * Google product taxonomy entries offered for the Merchant feed, "id — path".
     *
     * @return array<int, string>
     */
    private static function googleCategories(): array
    {
        $options = [];

        foreach (config()->array('google_taxonomy.categories') as $id => $path) {
            $options[(int) $id] = $id.' — '.$path;
        }

        return $options;
    }

    private const int PARENT_SEARCH_LIMIT = 50;

    /**
     * The first matches of a search for a parent. The category itself and everything below it are left out: choosing one of them
     * would close a loop.
     *
     * @return array<int, string>
     */
    private static function parentOptions(string $search, ?Category $record): array
    {
        $locale = app(Locales::class)->default()->code;

        return Category::query()
            ->with('translations')
            ->whereKeyNot(self::selfAndDescendantIds($record))
            ->whereHas('translations', static fn ($query) => $query->where('locale', $locale)->where('name', 'like', '%'.addcslashes($search, '%_\\').'%'))
            ->limit(self::PARENT_SEARCH_LIMIT)
            ->get()
            // The full path tells two categories with the same name apart.
            ->mapWithKeys(static fn (Category $category): array => [$category->id => app(CategoryPaths::class)->of($category->id)])
            ->all();
    }

    /**
     * Published categories a visitor of an archived one can be sent to; the category itself is left out.
     *
     * @return array<int, string>
     */
    private static function redirectOptions(string $search, ?Category $record): array
    {
        $locale = app(Locales::class)->default()->code;

        return Category::query()
            ->with('translations')
            ->where('status', PublicationStatus::Published->value)
            ->whereKeyNot($record instanceof Category ? [$record->id] : [])
            ->whereHas('translations', static fn ($query) => $query->where('locale', $locale)->where('name', 'like', '%'.addcslashes($search, '%_\\').'%'))
            ->limit(self::PARENT_SEARCH_LIMIT)
            ->get()
            ->mapWithKeys(static fn (Category $category): array => [$category->id => app(CategoryPaths::class)->of($category->id)])
            ->all();
    }

    private static function nameOf(mixed $id): ?string
    {
        $category = Category::query()->with('translations')->find($id);

        return $category instanceof Category ? app(CategoryPaths::class)->of($category->id) : null;
    }

    /**
     * @return list<int>
     */
    private static function selfAndDescendantIds(?Category $record): array
    {
        if (! $record instanceof Category) {
            return [];
        }

        $ids = [$record->id];
        $frontier = [$record->id];

        while ($frontier !== []) {
            $frontier = array_values(array_diff(Category::query()->whereIn('parent_id', $frontier)->pluck('id')->all(), $ids));
            $ids = [...$ids, ...$frontier];
        }

        return $ids;
    }
}
