<?php

declare(strict_types=1);

namespace App\Filament\Resources\Offers;

use App\Filament\Resources\Offers\Pages\CreateOffer;
use App\Filament\Resources\Offers\Pages\EditOffer;
use App\Filament\Resources\Offers\Pages\ListOffers;
use App\Filament\Schemas\FormLayout;
use App\Filament\Support\CatalogOptions;
use App\Filament\Support\MissingPrerequisite;
use App\Models\Locale;
use App\Models\Offer;
use App\Services\Localization\Locales;
use App\Services\Localization\MoneyFormatter;
use App\Services\Offers\OfferState;
use App\Services\Offers\OfferWriter;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Upsell / cross-sell offers (docs/06-panels/blueprints/admin-offer.md): the four placements of KMP-40, a zone and a customer group limit (KMP-41),
 * the offer's own discount (KMP-43, carried by a linked promotion) and the text in every active language.
 */
final class OfferResource extends Resource
{
    #[\Override]
    protected static ?string $model = Offer::class;

    #[\Override]
    protected static ?string $slug = 'offer';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    public static function form(Schema $schema): Schema
    {
        return FormLayout::split($schema, [
            FormLayout::card(__('form_layout.cards.texts'), [
                TextInput::make('title')->label(__('form_layout.in_language', ['field' => __('admin.offers.name'), 'language' => app(Locales::class)->default()->name]))->required()->maxLength(150)->columnSpanFull(),
                Textarea::make('body')->label(__('form_layout.in_language', ['field' => __('admin.offers.body'), 'language' => app(Locales::class)->default()->name]))->maxLength(1000)->columnSpanFull(),
            ]),
            self::translationFields(),
            FormLayout::card(__('form_layout.cards.offer_rules'), [
                MissingPrerequisite::product()->visible(static fn (): bool => ! MissingPrerequisite::hasProduct()),
                Select::make('kind')->label(__('admin.offers.kind'))->required()->default('cross_sell')->options(['cross_sell' => __('admin.offers.kinds.cross_sell'), 'upsell' => __('admin.offers.kinds.upsell')]),
                Select::make('placement')->label(__('admin.offers.placement'))->required()->default('cart')->options(self::placements()),
                Select::make('trigger_product_id')->label(__('admin.offers.trigger_product'))->searchable()->getSearchResultsUsing(static fn (string $search): array => CatalogOptions::products($search))->getOptionLabelUsing(static fn (mixed $value): ?string => CatalogOptions::productLabel($value))->requiredWithout('trigger_category_id')->different('offer_product_id'),
                Select::make('trigger_category_id')->label(__('admin.offers.trigger_category'))->searchable()->getSearchResultsUsing(static fn (string $search): array => CatalogOptions::categories($search))->getOptionLabelUsing(static fn (mixed $value): ?string => CatalogOptions::categoryLabel($value))->requiredWithout('trigger_product_id'),
                Select::make('offer_product_id')->label(__('admin.offers.offer_product'))->required()->live()->searchable()
                    ->helperText(static fn (mixed $state): ?string => is_numeric($state) && ! app(OfferState::class)->isPublished((int) $state) ? (string) __('order_ops.offer.unpublished') : null)->getSearchResultsUsing(static fn (string $search): array => CatalogOptions::products($search))->getOptionLabelUsing(static fn (mixed $value): ?string => CatalogOptions::productLabel($value)),
                TextInput::make('discount_percent')->label(__('admin.offers.discount'))->helperText(__('admin.offers.discount_help', ['min' => config()->integer('panel_limits.offers.min_discount_percent'), 'max' => config()->integer('panel_limits.offers.max_discount_percent')]))->integer()->minValue(config()->integer('panel_limits.offers.min_discount_percent'))->maxValue(config()->integer('panel_limits.offers.max_discount_percent'))->suffix('%'),
            ]),
        ], [
            FormLayout::aside(__('form_layout.cards.status'), [
                Toggle::make('is_active')->label(__('admin.offers.active'))->default(true),
            ]),
            FormLayout::aside(__('form_layout.cards.schedule'), [
                DateTimePicker::make('starts_at')->label(__('admin.coupons.starts')),
                DateTimePicker::make('ends_at')->label(__('admin.coupons.ends'))->after('starts_at'),
            ]),
            FormLayout::aside(__('form_layout.cards.audience'), [
                Select::make('zone_id')->label(__('admin.offers.zone'))->helperText(__('admin.offers.zone_help'))->options(static fn (): array => self::zoneOptions()),
                Select::make('customer_group_id')->label(__('admin.offers.customer_group'))->helperText(__('admin.offers.customer_group_help'))->options(static fn (): array => self::customerGroupOptions()),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->description(static fn (HasTable $livewire): string => OfferReportColumns::summary($livewire).' '.__('order_ops.offer.order_rule'))
            ->columns([
                TextColumn::make('title')->label(__('admin.offers.name'))->state(static fn (Offer $record): ?string => $record->getAttribute('first_title'))
                    ->searchable(query: static fn (Builder $query, string $search): Builder => $query->whereIn('offers.id', DB::table('offer_translations')->select('offer_id')->whereLike('title', '%'.addcslashes($search, '%_\\').'%'))),
                TextColumn::make('discount_bp')->label(__('campaigns.offers.discount_rate'))->placeholder('—')
                    ->formatStateUsing(static fn (int $state): string => app(MoneyFormatter::class)->percent($state, app()->getLocale())),
                ...OfferListColumns::make(),
                TextColumn::make('kind')->label(__('admin.offers.kind'))->badge()->formatStateUsing(static fn (string $state): string => (string) __('admin.offers.kinds.'.$state)),
                TextColumn::make('placement')->label(__('admin.offers.placement'))->formatStateUsing(static fn (string $state): string => (string) __('admin.offers.placements.'.$state)),
                ...OfferReportColumns::columns(),
            ])
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->select('offers.*')->addSelect([
                'first_title' => DB::table('offer_translations')->select('title')->whereColumn('offer_translations.offer_id', 'offers.id')->orderBy('id')->limit(1),
            ]))
            ->defaultSort('sort_order')
            // The order matters among the offers of one place, so rows are dragged only while one place is filtered.
            ->reorderable('sort_order', static fn (HasTable $livewire): bool => filled($livewire->getTableFilterState('placement')['value'] ?? null))
            ->filters([
                OfferReportColumns::periodFilter(),
                SelectFilter::make('placement')->label(__('admin.offers.placement'))->options(static fn (): array => (array) __('admin.offers.placements')),
                SelectFilter::make('kind')->label(__('admin.offers.kind'))->options(static fn (): array => (array) __('admin.offers.kinds')),
                TernaryFilter::make('is_active')->label(__('admin.offers.active')),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOffers::route('/'),
            'create' => CreateOffer::route('/create'),
            'edit' => EditOffer::route('/{record}/edit'),
        ];
    }

    public static function getModelLabel(): string
    {
        return __('model_labels.offer');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.offers.title');
    }

    /**
     * @return array<string, string>
     */
    private static function placements(): array
    {
        return collect(['product_page', 'cart', 'checkout', 'thank_you'])->mapWithKeys(static fn (string $placement): array => [$placement => (string) __('admin.offers.placements.'.$placement)])->all();
    }

    /**
     * The texts of the other languages in tabs; the shop's main language is the "texts" card above.
     */
    private static function translationFields(): Section
    {
        $others = app(OfferWriter::class)->otherLocales();
        $tabs = array_map(static fn (Locale $locale): Tab => Tab::make($locale->name)->statePath('translations.'.$locale->code)->schema([
            TextInput::make('title')->label(__('form_layout.in_language', ['field' => __('admin.offers.name'), 'language' => $locale->name]))->maxLength(150),
            Textarea::make('body')->label(__('form_layout.in_language', ['field' => __('admin.offers.body'), 'language' => $locale->name]))->maxLength(1000),
        ]), $others);

        return Section::make(__('form_layout.translations'))->visible($tabs !== [])->columns(1)->columnSpanFull()
            ->schema([Tabs::make('offer_languages')->contained(false)->columnSpanFull()->tabs($tabs)]);
    }

    /**
     * @return array<int, string>
     */
    private static function zoneOptions(): array
    {
        $locale = app(Locales::class)->default()->code;

        return DB::table('zones')->join('zone_translations', 'zone_translations.zone_id', '=', 'zones.id')
            ->where('zone_translations.locale', $locale)->orderBy('zone_translations.name')->pluck('zone_translations.name', 'zones.id')->all();
    }

    /**
     * @return array<int, string>
     */
    private static function customerGroupOptions(): array
    {
        return DB::table('customer_groups')->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all();
    }
}
