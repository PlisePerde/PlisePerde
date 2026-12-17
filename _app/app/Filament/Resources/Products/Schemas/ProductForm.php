<?php

declare(strict_types=1);

namespace App\Filament\Resources\Products\Schemas;

use App\Enums\MaterialUnit;
use App\Enums\PriceVatDisplay;
use App\Enums\PricingStrategy;
use App\Enums\ProductType;
use App\Enums\PublicationStatus;
use App\Filament\Resources\Products\ProductStatusGuard;
use App\Filament\Schemas\ColourSelect;
use App\Filament\Schemas\ContentEditorField;
use App\Filament\Schemas\EnumOptions;
use App\Filament\Schemas\FormLayout;
use App\Filament\Schemas\LibraryGallery;
use App\Filament\Schemas\QuantityInput;
use App\Filament\Schemas\RelatedLinksSection;
use App\Filament\Schemas\RichTextField;
use App\Filament\Schemas\SeoSection;
use App\Filament\Schemas\TranslationReviewFields;
use App\Filament\Schemas\TranslationTabs;
use App\Filament\Support\MissingPrerequisite;
use App\Models\Category;
use App\Models\ColourSeries;
use App\Models\Media;
use App\Models\Product;
use App\Models\TaxClass;
use App\Services\Catalog\ProductCategories;
use App\Services\Catalog\ProductCurationOptions;
use App\Services\Catalog\ProductTags;
use App\Services\Localization\Locales;
use App\Services\Media\SeoFileName;
use App\Services\Store\ProductVideo;
use App\Settings\ContactSettings;
use Closure;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

final class ProductForm
{
    /**
     * The columns that decide a product's price or VAT: only a role with `edit_prices` writes them (roles-permissions.md section 3.1,
     * the content editor has no price field). The form locks them and the edit page drops them again on the server.
     */
    /**
     * A filled video link must be a YouTube address of the configured hosts (ADR-0797, ADR-0798).
     *
     * @return Closure(string, mixed, Closure): void
     */
    private static function youtubeRule(): Closure
    {
        return static function (string $attribute, mixed $value, Closure $fail): void {
            if (is_string($value) && $value !== '' && app(ProductVideo::class)->youtubeId($value) === null) {
                $fail(__('admin.catalog.video_url_invalid'));
            }
        };
    }

    public const array PRICE_COLUMNS = ['pricing_strategy', 'tax_class_id', 'price_vat_display', 'production_lead_days', 'production_lead_days_min', 'is_fixed_price_exception'];

    public static function mayEditPrices(): bool
    {
        return (bool) Auth::user()?->can('edit_prices');
    }

    /**
     * A new product still needs its price columns (the strategy and tax class are required), so only an existing one is locked.
     */
    private static function pricesLocked(?Product $record): bool
    {
        return $record instanceof Product && ! self::mayEditPrices();
    }

    private static function pickedProducts(string $name, string $label): Select
    {
        return Select::make($name)->label($label)->multiple()->reorderable()->searchable()->native(false)->maxItems(ProductCurationOptions::MAX_PICKS)
            ->getSearchResultsUsing(static fn (string $search, ?Product $record): array => app(ProductCurationOptions::class)->search($search, $record?->id))
            ->getOptionLabelsUsing(static fn (array $values): array => app(ProductCurationOptions::class)->labels(array_values(array_map(intval(...), $values))));
    }

    /**
     * Active classes, plus the product's own class when it was switched off, so an edit does not lose it silently.
     *
     * @return array<int, string>
     */
    private static function taxClassOptions(?Product $record): array
    {
        return TaxClass::query()->where('is_active', true)->when($record instanceof Product, static fn ($query) => $query->orWhere('id', $record?->tax_class_id))->orderBy('name')->get()
            ->mapWithKeys(static fn (TaxClass $class): array => [$class->id => $class->is_active ? $class->name : (string) __('tax_guards.inactive_class', ['name' => $class->name])])->all();
    }

    public static function configure(Schema $schema): Schema
    {
        return FormLayout::split($schema, [
            FormLayout::card(__('form_layout.cards.general'), [
                Select::make('type')
                    ->label(__('admin.catalog.type'))
                    ->options(EnumOptions::for(ProductType::class))
                    ->required()
                    ->live()
                    ->disabled(static fn (?Product $record): bool => $record?->published_at !== null)
                    ->dehydrated(static fn (?Product $record): bool => $record?->published_at === null)
                    ->helperText(static fn (?Product $record): ?string => $record?->published_at !== null ? (string) __('admin.catalog.type_locked') : null),
                Select::make('pricing_strategy')
                    ->label(__('admin.catalog.pricing_strategy'))
                    ->options(static fn (Get $get): array => self::strategyOptions($get('type')))
                    ->required()
                    ->live()
                    ->disabled(static fn (?Product $record): bool => self::pricesLocked($record))->dehydrated(static fn (?Product $record): bool => ! self::pricesLocked($record))
                    ->rule(static fn (Get $get, ?Product $record): Closure => static function (string $attribute, mixed $value, Closure $fail) use ($get, $record): void {
                        $type = $record?->published_at !== null ? $record->type->value : $get('type');
                        $strategy = is_string($value) ? PricingStrategy::tryFrom($value) : $value;
                        $allowed = ProductType::tryFrom((string) ($type instanceof ProductType ? $type->value : $type))?->allowedPricingStrategies((bool) $get('is_fixed_price_exception')) ?? [];

                        if (! in_array($strategy, $allowed, true)) {
                            $fail(__('admin.catalog.strategy_invalid'));
                        }
                    }),
                Select::make('tax_class_id')
                    ->label(__('admin.catalog.tax_class'))
                    ->options(static fn (?Product $record): array => self::taxClassOptions($record))
                    ->required()
                    ->disabled(static fn (?Product $record): bool => self::pricesLocked($record))->dehydrated(static fn (?Product $record): bool => ! self::pricesLocked($record)),
                Select::make('price_vat_display')
                    ->label(__('order_ops.vat_display.label'))
                    ->options(PriceVatDisplay::options())
                    ->placeholder((string) __('order_ops.vat_display.inherit'))
                    ->helperText(__('order_ops.vat_display.product_help'))
                    ->native(false)
                    ->disabled(static fn (?Product $record): bool => self::pricesLocked($record))->dehydrated(static fn (?Product $record): bool => ! self::pricesLocked($record)),
                TextInput::make('production_lead_days_min')->label(__('admin.catalog.production_lead_days_min'))->helperText(__('admin.catalog.production_lead_days_min_hint'))->suffix(__('units.days'))->integer()->minValue(0)->lte('production_lead_days')->maxValue(config()->integer('panel_limits.products.max_lead_days'))->disabled(static fn (?Product $record): bool => self::pricesLocked($record))->dehydrated(static fn (?Product $record): bool => ! self::pricesLocked($record)),
                TextInput::make('production_lead_days')->label(__('admin.catalog.production_lead_days'))->suffix(__('units.days'))->integer()->minValue(0)->maxValue(config()->integer('panel_limits.products.max_lead_days'))->disabled(static fn (?Product $record): bool => self::pricesLocked($record))->dehydrated(static fn (?Product $record): bool => ! self::pricesLocked($record)),
            ]),
            TranslationTabs::card(static fn (string $prefix, string $locale): array => [
                TextInput::make($prefix.'.name')
                    ->label(__('admin.catalog.name'))
                    ->maxLength(255)
                    ->required($prefix === 'translations.'.app(Locales::class)->default()->code),
                TextInput::make($prefix.'.short_name')->label(__('admin.catalog.short_name'))->helperText(__('admin.catalog.short_name_hint'))->maxLength(80)
                    ->visible(static fn (Get $get): bool => $get('type') === ProductType::FabricSample->value),
                Textarea::make($prefix.'.tagline')->label(__('admin.catalog.tagline'))->helperText(__('admin.catalog.tagline_hint'))->rows(2)->maxLength(255),
                RichTextField::make($prefix.'.short_description')->label(__('admin.catalog.short_description'))->maxLength(2000),
                RichTextField::make($prefix.'.description')->label(__('admin.catalog.description')),
                TagsInput::make($prefix.'.tags')->label(__('admin.catalog.tags'))->helperText(__('admin.catalog.tags_hint'))->nestedRecursiveRules(['max:'.ProductTags::MAX_LENGTH])->dehydrated(false),
                TextInput::make($prefix.'.material')->label(__('colours.product.material'))->helperText(__('colours.product.material_hint'))->maxLength(200),
                ContentEditorField::make($prefix.'.blocks', (string) __('admin.pages.content')),
                RichTextField::make($prefix.'.safety_warning')->label(__('admin.catalog.safety_warning'))->helperText(__('admin.catalog.safety_warning_hint'))->maxLength(2000),
                RichTextField::make($prefix.'.limitations')->label(__('wizard_details.limitations'))->helperText(__('wizard_details.limitations_hint'))->maxLength(3000),
                ...TranslationReviewFields::make($prefix, $locale),
            ], withSlug: true),
            FormLayout::card(__('form_layout.cards.sizes'), [
                self::size('default_width_mm'),
                self::size('default_height_mm'),
                self::size('min_width_mm')->lte('max_width_mm'),
                self::size('max_width_mm')->gte('min_width_mm'),
                self::size('min_height_mm')->lte('max_height_mm'),
                self::size('max_height_mm')->gte('min_height_mm'),
                QuantityInput::base(TextInput::make('min_billable_area_mm2')->label(__('admin.catalog.min_billable_area_mm2'))->integer()->minValue(0), static fn (): MaterialUnit => MaterialUnit::SquareMillimetre),
                TextInput::make('tolerance_mm')->label(__('admin.catalog.tolerance_mm'))->suffix('mm')->integer()->minValue(0)->maxValue(config()->integer('panel_limits.products.max_tolerance_mm')),
            ])->visible(static fn (Get $get): bool => $get('type') === ProductType::MadeToMeasure->value),
            FormLayout::card(__('form_layout.cards.packaging'), [
                TextInput::make('packaging.section_width_mm')->label(__('admin.shipping.section_width'))->integer()->minValue(1)->dehydrated(false)->requiredWith('packaging.section_height_mm'),
                TextInput::make('packaging.section_height_mm')->label(__('admin.shipping.section_height'))->integer()->minValue(1)->dehydrated(false)->requiredWith('packaging.section_width_mm'),
                TextInput::make('packaging.base_weight_g')->label(__('admin.shipping.base_weight'))->integer()->minValue(0)->dehydrated(false),
                TextInput::make('packaging.weight_per_m2_g')->label(__('admin.shipping.weight_per_m2'))->integer()->minValue(0)->dehydrated(false),
                TextInput::make('package_padding_mm')->label(__('admin.shipping.package_padding'))->integer()->minValue(0)->helperText(__('admin.shipping.package_padding_hint')),
            ])->visible(static fn (Get $get): bool => $get('type') === ProductType::MadeToMeasure->value),
            FormLayout::card(__('form_layout.cards.images'), [
                LibraryGallery::make('gallery')
                    ->label(__('admin.catalog.gallery'))
                    ->collection(Product::GALLERY_COLLECTION)
                    ->fileNameUsing(static fn (Media $source, Get $get): string => app(SeoFileName::class)->make(
                        (string) $get('translations.'.app(Locales::class)->default()->code.'.name'),
                        pathinfo($source->file_name, PATHINFO_EXTENSION) ?: 'webp',
                    ))->columnSpanFull(),
                TextInput::make('video_url')->label(__('admin.catalog.video_url'))->helperText(__('admin.catalog.video_url_hint'))
                    ->url()->maxLength(255)->prohibits('video_file')->rule(static fn (): Closure => self::youtubeRule())->columnSpanFull(),
                FileUpload::make('video_file')->label(__('admin.catalog.video_file'))->helperText(__('admin.catalog.video_file_hint'))
                    ->disk('public')->directory(config()->string('uploads.product_video.directory'))->visibility('public')
                    ->acceptedFileTypes(array_map(strval(...), config()->array('uploads.product_video.mimes')))
                    ->maxSize(config()->integer('uploads.content_video_max_kilobytes'))
                    ->getUploadedFileNameForStorageUsing(static fn (TemporaryUploadedFile $file, Get $get): string => app(SeoFileName::class)->make(
                        (string) $get('translations.'.app(Locales::class)->default()->code.'.name').' video',
                        $file->guessExtension() ?? 'mp4',
                    ))->columnSpanFull(),
                TextInput::make('measure_video_url')->label(__('admin.catalog.measure_video_url'))->helperText(__('admin.catalog.measure_video_url_hint'))
                    ->url()->maxLength(255)->rule(static fn (): Closure => self::youtubeRule()),
                TextInput::make('install_video_url')->label(__('admin.catalog.install_video_url'))->helperText(__('admin.catalog.install_video_url_hint'))
                    ->url()->maxLength(255)->rule(static fn (): Closure => self::youtubeRule()),
            ]),
            SeoSection::faqSection(),
            RelatedLinksSection::make(),
            SeoSection::make(),
        ], [
            FormLayout::aside(__('form_layout.cards.status'), [
                Select::make('status')
                    ->label(__('admin.catalog.status_label'))
                    ->options(EnumOptions::for(PublicationStatus::class))
                    ->default('draft')
                    ->required()
                    ->rule(static fn (Get $get, ?Product $record): Closure => static function (string $attribute, mixed $value, Closure $fail) use ($get, $record): void {
                        foreach (app(ProductStatusGuard::class)->refusals($value, $get, $record) as $message) {
                            $fail($message);
                        }
                    }),
                Toggle::make('has_stock_tracking')->label(__('admin.catalog.has_stock_tracking')),
                Toggle::make('has_cords')->label(__('admin.catalog.has_cords'))->helperText(__('admin.catalog.has_cords_hint')),
                Toggle::make('has_electrics')->label(__('admin.catalog.has_electrics'))->helperText(__('admin.catalog.has_electrics_hint')),
                Toggle::make('is_fixed_price_exception')
                    ->label(__('admin.catalog.is_fixed_price_exception'))
                    ->visible(static fn (Get $get): bool => $get('type') === ProductType::MadeToMeasure->value && $get('pricing_strategy') === PricingStrategy::Fixed->value)
                    ->dehydrateStateUsing(static fn (mixed $state): bool => (bool) $state)
                    ->disabled(static fn (?Product $record): bool => self::pricesLocked($record))->dehydrated(static fn (?Product $record): bool => ! self::pricesLocked($record)),
            ]),
            FormLayout::aside(__('form_layout.cards.categories'), [
                MissingPrerequisite::category()->visible(static fn (): bool => ! MissingPrerequisite::hasCategory()),
                Select::make('category_ids')
                    ->label(__('admin.catalog.categories'))
                    ->multiple()
                    ->options(static fn (): array => self::categoryOptions())
                    ->dehydrated(false),
                Select::make('primary_category_id')
                    ->label(__('admin.catalog.primary_category'))
                    ->helperText(static fn (?Product $record): ?string => self::primaryCategoryWarning($record))
                    ->options(static fn (): array => self::categoryOptions())
                    ->dehydrated(false),
            ]),
            FormLayout::aside(__('colours.product.colour'), [
                ColourSelect::make()->dehydrated(false),
                Select::make('colour_series_id')->label(__('colours.fields.series'))->helperText(__('colours.fields.series_hint'))->options(static fn (): array => self::seriesOptions())->searchable()->native(false)->exists('colour_series', 'id')->dehydrated(false),
            ]),
            FormLayout::aside(__('form_layout.cards.curation'), [
                self::pickedProducts('curation.related', __('admin.catalog.curation_related'))->helperText(__('admin.catalog.curation_related_hint')),
                self::pickedProducts('curation.complementary', __('admin.catalog.curation_complementary')),
                Select::make('curation.guide_page_id')->label(__('admin.catalog.curation_guide'))->searchable()->native(false)->options(static fn (): array => app(ProductCurationOptions::class)->guides()),
            ]),
            FormLayout::aside(__('form_layout.cards.product_identity'), [
                TextInput::make('brand')->label(__('admin.catalog.brand'))->maxLength(100)->datalist(static fn (): array => DB::table('brands')->orderBy('sort_order')->pluck('name')->map(strval(...))->all())->helperText(__('admin.catalog.brand_hint')),
                TextInput::make('hs_code')->label(__('admin_operations.customs.hs_code'))->helperText(__('admin_operations.customs.hint'))->maxLength(12)->regex('/^[0-9]{4,12}$/'),
                Select::make('origin_country_code')->label(__('admin_operations.customs.origin'))->options(static fn (): array => DB::table('countries')->orderBy('code')->pluck('code', 'code')->all())->searchable()->exists('countries', 'code')
                    ->default(static fn (): string => app(ContactSettings::class)->address_country),
            ]),
        ]);
    }

    /**
     * @return array<int, string>
     */
    private static function seriesOptions(): array
    {
        $locale = app(Locales::class)->default()->code;

        return ColourSeries::query()->with('translations')->orderBy('code_key')->get()
            ->mapWithKeys(static fn (ColourSeries $series): array => [$series->id => (string) ($series->translated('name', $locale) ?? $series->code_key)])->all();
    }

    /**
     * The storefront breadcrumb skips a primary category that is not published; the editor is told which one is used.
     */
    private static function primaryCategoryWarning(?Product $record): ?string
    {
        $categories = app(ProductCategories::class);
        $unavailable = $record instanceof Product ? $categories->unavailablePrimary($record) : null;

        if (! $record instanceof Product || ! $unavailable instanceof Category) {
            return null;
        }

        $locale = app(Locales::class)->default()->code;
        $shown = $categories->trailCategory($record, $locale);

        return (string) __($shown === null ? 'product_publication.primary_category_unavailable' : 'product_publication.primary_category_fallback', [
            'category' => (string) ($unavailable->translated('name', $locale) ?? '#'.$unavailable->id),
            'fallback' => (string) ($shown['name'] ?? ''),
        ]);
    }

    private static function size(string $name): TextInput
    {
        return TextInput::make($name)
            ->label(__('admin.catalog.'.$name))
            ->integer()
            ->minValue(1)
            ->suffix('mm')
            ->required(static fn (Get $get): bool => $get('type') === ProductType::MadeToMeasure->value);
    }

    /**
     * @return array<string, string>
     */
    private static function strategyOptions(mixed $type): array
    {
        $all = EnumOptions::for(PricingStrategy::class);

        return $type === ProductType::MadeToMeasure->value ? $all : [PricingStrategy::Fixed->value => $all[PricingStrategy::Fixed->value]];
    }

    /**
     * @return array<int, string>
     */
    private static function categoryOptions(): array
    {
        $locale = app(Locales::class)->default()->code;

        return Category::query()->with('translations')->get()
            ->mapWithKeys(static fn (Category $category): array => [$category->id => (string) ($category->translated('name', $locale) ?? '#'.$category->id)])
            ->all();
    }
}
