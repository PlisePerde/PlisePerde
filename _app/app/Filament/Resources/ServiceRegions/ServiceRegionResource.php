<?php

declare(strict_types=1);

namespace App\Filament\Resources\ServiceRegions;

use App\Enums\PublicationStatus;
use App\Filament\Concerns\AddressesRecordsBySlug;
use App\Filament\Resources\Pages\PageResource;
use App\Filament\Resources\ServiceRegions\Pages\CreateServiceRegion;
use App\Filament\Resources\ServiceRegions\Pages\EditServiceRegion;
use App\Filament\Resources\ServiceRegions\Pages\ListServiceRegions;
use App\Filament\Schemas\ContentBlocksTabs;
use App\Filament\Schemas\EnumOptions;
use App\Filament\Schemas\FormLayout;
use App\Filament\Schemas\PublicationScheduleFields;
use App\Filament\Schemas\RelatedLinksSection;
use App\Filament\Schemas\SeoSection;
use App\Filament\Support\DiscardDraftAction;
use App\Models\District;
use App\Models\Page;
use App\Models\Province;
use App\Models\ServiceRegion;
use App\Services\Content\PageReferences;
use App\Services\Content\ServiceRegionCoverage;
use App\Services\Localization\Locales;
use App\Services\Regions\ProvinceNeighbours;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * The service regions hub and the page of every country, province, area and district, edited like CMS pages but in the main
 * language only (docs/06-panels/blueprints/admin-service-region.md, spec 080). The text, address, status and SEO are saved by
 * PageEditor; the region card beside them (level, parent, reference rows, delivery time) by ServiceRegionEditor. How a region
 * is served (our own teams or cargo) is never typed here: it is read from the service settings and shown as a notice.
 */
final class ServiceRegionResource extends Resource
{
    use AddressesRecordsBySlug;

    #[\Override]
    protected static ?string $model = Page::class;

    #[\Override]
    protected static ?string $slug = 'service-region';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    public static function form(Schema $schema): Schema
    {
        return FormLayout::split($schema, [
            Callout::make(__('order_ops.content.unpublish_title'))->warning()->columnSpanFull()
                ->description(static fn (?Page $record): string => $record instanceof Page ? (string) __('order_ops.content.unpublish_effect', app(PageReferences::class)->of($record->id)) : '')
                ->visible(static fn (Get $get, ?Page $record): bool => $record instanceof Page && $record->status === PublicationStatus::Published && $get('status') !== PublicationStatus::Published->value),
            Callout::make(static fn (?Page $record): string => (string) __('admin.service_regions.coverage_modes.'.self::modeOf($record)))->info()->columnSpanFull()
                ->description(__('admin.service_regions.coverage_hint'))
                ->visible(static fn (?Page $record): bool => self::modeOf($record) !== null),
            ContentBlocksTabs::card('admin.pages', 'summary', mainOnly: true),
            SeoSection::faqSection(mainOnly: true),
            RelatedLinksSection::make(mainOnly: true),
            SeoSection::make(mainOnly: true)->columnSpanFull(),
        ], [
            FormLayout::aside(__('form_layout.cards.status'), [
                Select::make('status')->label(__('admin_common.status'))->required()->default('draft')->live()->options(EnumOptions::for(PublicationStatus::class))
                    // The hub is the first step of every region's breadcrumb, so it is never archived.
                    ->disableOptionWhen(static fn (string $value, ?Page $record): bool => $value === PublicationStatus::Archived->value && $record?->kind === Page::KIND_SERVICE_REGION_HUB),
                PublicationScheduleFields::publishAt(),
            ]),
            FormLayout::aside(__('admin.service_regions.region_card'), [
                Select::make('region.level')->label(__('admin.service_regions.level'))->required()->live()->options(self::levels()),
                TextInput::make('region.place_name')->label(__('admin.service_regions.place_name'))->required()->maxLength(120),
                Select::make('region.parent_page_id')->label(__('admin.service_regions.parent'))->searchable()->options(static fn (?Page $record): array => self::parents($record)),
                Select::make('region.province_id')->label(__('admin.service_regions.province'))->searchable()->live()->options(static fn (): array => Province::optionsOf('TR'))
                    ->afterStateUpdated(static function (Set $set, mixed $state): void {
                        $set('region.district_id', null);
                        // The list belongs to the province, not to the page: another province brings its own neighbours.
                        $set('region.neighbour_province_ids', is_numeric($state) ? app(ProvinceNeighbours::class)->of((int) $state) : []);
                    }),
                Select::make('region.district_id')->label(__('admin.service_regions.district'))->searchable()
                    ->options(static fn (Get $get): array => is_numeric($get('region.province_id')) ? District::activeOf((int) $get('region.province_id'))->pluck('name', 'id')->all() : []),
                Select::make('region.neighbour_province_ids')->label(__('admin.service_regions.neighbours'))->helperText(__('admin.service_regions.neighbours_help'))->multiple()->searchable()
                    ->options(static fn (Get $get): array => array_diff_key(Province::optionsOf('TR'), [(int) $get('region.province_id') => true]))
                    ->visible(static fn (Get $get): bool => $get('region.level') === ServiceRegion::LEVEL_PROVINCE && is_numeric($get('region.province_id'))),
                TextInput::make('region.delivery_min_days')->label(__('admin.service_regions.delivery_min'))->required()->integer()->minValue(1)->maxValue(60)->default(3),
                TextInput::make('region.delivery_max_days')->label(__('admin.service_regions.delivery_max'))->required()->integer()->minValue(1)->maxValue(60)->default(7)->gte('region.delivery_min_days'),
                TextInput::make('region.sort_order')->label(__('admin.service_regions.sort_order'))->integer()->minValue(0)->default(0),
            ])->visible(static fn (?Page $record): bool => $record?->kind !== Page::KIND_SERVICE_REGION_HUB),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->label(__('admin.pages.title_field'))->state(static fn (Page $record): string => (string) ($record->translation(app(Locales::class)->default()->code)->title ?? $record->translations->first()->title ?? '—'))
                    ->searchable(query: static fn (Builder $query, string $search): Builder => $query->whereHas('translations', static fn (Builder $translations): Builder => $translations->whereLike('title', '%'.addcslashes($search, '%_\\').'%'))),
                TextColumn::make('kind')->label(__('admin.pages.kind'))->badge()->formatStateUsing(static fn (string $state): string => (string) __('admin.service_regions.kinds.'.$state)),
                TextColumn::make('level')->label(__('admin.service_regions.level'))->state(static fn (Page $record): ?string => $record->serviceRegion?->level)->formatStateUsing(static fn (?string $state): string => $state === null ? '—' : (string) __('admin.service_regions.levels.'.$state)),
                TextColumn::make('coverage')->label(__('admin.service_regions.coverage'))->badge()
                    ->state(static fn (Page $record): ?string => self::modeOf($record))
                    ->formatStateUsing(static fn (?string $state): string => $state === null ? '—' : (string) __('admin.service_regions.coverage_modes.'.$state))
                    ->color(static fn (?string $state): string => $state === ServiceRegionCoverage::VISIT ? 'success' : 'gray'),
                PublicationScheduleFields::statusColumn(),
                TextColumn::make('updated_at')->label(__('admin.pages.updated'))->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('level')->label(__('admin.service_regions.level'))->options(self::levels())
                    ->query(static fn (Builder $query, array $data): Builder => ($data['value'] ?? null) === null ? $query : $query->whereIn($query->getModel()->qualifyColumn('id'), ServiceRegion::query()->where('level', $data['value'])->select('page_id'))),
                SelectFilter::make('status')->label(__('admin_common.status'))->options(EnumOptions::for(PublicationStatus::class)),
            ])
            ->defaultSort('id')
            ->recordActions([EditAction::make(), DiscardDraftAction::make()]);
    }

    /**
     * Only the hub and the region pages; the CMS pages screen lists everything else.
     *
     * @return Builder<Model>
     */
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();

        return $query->with(['translations', 'panelSlugs', 'serviceRegion.province', 'serviceRegion.district'])->whereIn($query->getModel()->qualifyColumn('kind'), Page::SERVICE_REGION_KINDS);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListServiceRegions::route('/'),
            'create' => CreateServiceRegion::route('/create'),
            'edit' => EditServiceRegion::route('/{record}/edit'),
        ];
    }

    public static function getModelLabel(): string
    {
        return __('model_labels.service_region');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.service_regions.title');
    }

    /**
     * The form state of a region page: the page fields and the region card.
     *
     * @return array<string, mixed>
     */
    public static function stateOf(Page $page): array
    {
        $region = $page->serviceRegion;

        return [
            ...PageResource::stateOf($page),
            'region' => $region instanceof ServiceRegion ? [
                'level' => $region->level, 'place_name' => $region->place_name, 'parent_page_id' => $region->parent_page_id, 'province_id' => $region->province_id,
                'district_id' => $region->district_id, 'delivery_min_days' => $region->delivery_min_days, 'delivery_max_days' => $region->delivery_max_days, 'sort_order' => $region->sort_order,
                'neighbour_province_ids' => $region->level === ServiceRegion::LEVEL_PROVINCE && $region->province_id !== null ? app(ProvinceNeighbours::class)->of($region->province_id) : [],
            ] : [],
        ];
    }

    /**
     * How the region is served right now, from the service settings; null for the hub, which is no place.
     */
    private static function modeOf(?Page $page): ?string
    {
        $region = $page?->serviceRegion;

        return $region instanceof ServiceRegion ? app(ServiceRegionCoverage::class)->modeOf($region) : null;
    }

    /**
     * @return array<string, string>
     */
    private static function levels(): array
    {
        return array_combine(ServiceRegion::LEVELS, array_map(static fn (string $level): string => (string) __('admin.service_regions.levels.'.$level), ServiceRegion::LEVELS));
    }

    /**
     * The region pages a region can be placed under: every region page but itself, by title.
     *
     * @return array<int, string>
     */
    private static function parents(?Page $record): array
    {
        $default = app(Locales::class)->default()->code;

        $query = Page::query()->where('kind', Page::KIND_SERVICE_REGION);

        if ($record instanceof Page) {
            $query->whereKeyNot($record->id);
        }

        return $query->with(['translations' => static fn ($translations) => $translations->select(['id', 'page_id', 'locale', 'title'])])->orderBy('id')->get()
            ->mapWithKeys(static fn (Page $page): array => [$page->id => (string) ($page->translation($default)->title ?? '—')])->all();
    }
}
