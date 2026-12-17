<?php

declare(strict_types=1);

namespace App\Filament\Resources\OptionGroups\RelationManagers;

use App\Enums\ColourFamily;
use App\Enums\LightTransmission;
use App\Enums\PriceAdjustmentKind;
use App\Enums\ProductType;
use App\Filament\Resources\OptionGroups\Actions\OptionImportActions;
use App\Filament\Resources\OptionGroups\Actions\OptionMaterialMappingAction;
use App\Filament\Resources\OptionGroups\Actions\SampleLabelQrAction;
use App\Filament\Resources\OptionGroups\OptionSurchargeText;
use App\Filament\Schemas\ColourSelect;
use App\Filament\Schemas\EnumOptions;
use App\Filament\Schemas\FormLayout;
use App\Filament\Schemas\LibraryGallery;
use App\Filament\Schemas\MinorUnitInput;
use App\Filament\Schemas\RichTextField;
use App\Filament\Schemas\TranslationTabs;
use App\Filament\Support\CatalogOptions;
use App\Filament\Tables\Columns\MissingLanguagesColumn;
use App\Models\Media;
use App\Models\Option;
use App\Models\OptionGroup;
use App\Models\Product;
use App\Services\Catalog\CatalogImpact;
use App\Services\Catalog\Colours\ColourAssignments;
use App\Services\Catalog\OptionWriter;
use App\Services\Localization\Locales;
use App\Services\Media\ReadableFolders;
use App\Services\Media\SeoFileName;
use App\Services\Pricing\NegativeSurchargeGuard;
use App\Services\Pricing\PriceEntry;
use App\Services\Regions\BaseCurrency;
use App\Settings\SecuritySettings;
use Closure;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ColorColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * Values of one option group with surcharge, light transmission (fabric only) and five-language names (SCT-04).
 * The value code is ASCII and cannot change after creation; values are never deleted, only deactivated (SCT-10).
 */
final class OptionsRelationManager extends RelationManager
{
    #[\Override]
    protected static string $relationship = 'options';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin.catalog.options');
    }

    /**
     * A fabric is sold as a made-to-measure product (ADR-0834); the list offers only those.
     */
    private static function madeToMeasure(QueryBuilder $query): void
    {
        $query->where('products.type', ProductType::MadeToMeasure->value);
    }

    public function form(Schema $schema): Schema
    {
        return FormLayout::single($schema, [
            FormLayout::card(__('form_layout.cards.general'), [
                TextInput::make('value_key')
                    ->label(__('admin.catalog.value_key'))
                    ->helperText(__('admin.catalog.code_key_hint'))
                    ->required()
                    ->maxLength(64)
                    ->regex('/^[a-z0-9_]+$/')
                    ->validationMessages(['regex' => (string) __('admin.catalog.value_key_format')])
                    ->disabled(static fn (?Option $record): bool => $record instanceof Option)
                    ->dehydrated(static fn (?Option $record): bool => ! $record instanceof Option),
                TextInput::make('colour_hex')->label(__('admin.catalog.colour'))->regex('/^#[0-9A-Fa-f]{6}$/')->maxLength(7),
                Select::make('light_transmission_key')
                    ->label(__('admin.catalog.light_transmission'))
                    ->helperText(__('admin.catalog.light_transmission_hint'))
                    ->options(EnumOptions::for(LightTransmission::class))
                    ->nullable()
                    ->visible(fn (): bool => $this->getOwnerRecord() instanceof OptionGroup && $this->getOwnerRecord()->code_key === OptionGroup::FABRIC_CODE),
                Select::make('colour_family_key')->label(__('wizard_details.colour_family'))->options(EnumOptions::for(ColourFamily::class))->nullable()
                    ->visible(fn (): bool => $this->isFabricGroup()),
                ColourSelect::make()->visible(fn (): bool => $this->isFabricGroup()),
                Select::make('source_product_id')->label(__('admin.catalog.source_product'))->helperText(__('admin.catalog.source_product_hint'))->searchable()->nullable()
                    ->options(static fn (): array => CatalogOptions::products('', self::madeToMeasure(...)))->getSearchResultsUsing(static fn (string $search): array => CatalogOptions::products($search, self::madeToMeasure(...)))
                    ->getOptionLabelUsing(static fn (mixed $value): ?string => CatalogOptions::productLabel($value))
                    ->visible(fn (): bool => $this->isFabricGroup()),
                Toggle::make('is_wet_area_suitable')->label(__('wizard_details.wet_area'))->helperText(__('wizard_details.wet_area_hint'))
                    ->visible(fn (): bool => $this->isFabricGroup()),
                TextInput::make('min_clearance_mm')->label(__('wizard_details.min_clearance'))->helperText(__('wizard_details.min_clearance_hint'))->integer()->minValue(1)->maxValue(1000)->nullable(),
                Toggle::make('is_active')->label(__('admin.catalog.is_active'))->default(true),
            ]),
            FormLayout::card(__('form_layout.cards.pricing'), [
                Select::make('price_adjustment_kind')->label(__('admin.catalog.price_adjustment_kind'))->options(EnumOptions::for(PriceAdjustmentKind::class))->default('none')->required()->live(),
                MinorUnitInput::make('price_adjustment_minor', signed: true)
                    ->label(__('admin.catalog.price_adjustment').' ('.app(BaseCurrency::class)->code().')')
                    ->helperText(static fn (): string => app(PriceEntry::class)->hint())
                    ->visible(static fn (Get $get): bool => in_array($get('price_adjustment_kind'), ['fixed', 'per_area'], true))
                    ->rule(static fn (Get $get, ?Option $record): Closure => self::neverBelowZero($get, $record)),
                MinorUnitInput::percent('price_adjustment_bp', signed: true)
                    ->label(__('admin.catalog.price_adjustment').' (%)')
                    ->visible(static fn (Get $get): bool => $get('price_adjustment_kind') === 'percent')
                    ->rule(static fn (Get $get, ?Option $record): Closure => self::neverBelowZero($get, $record)),
            ]),
            FormLayout::card(__('form_layout.cards.images'), [
                SpatieMediaLibraryFileUpload::make('certificate')->label(__('wizard_details.certificate'))->helperText(__('wizard_details.certificate_hint'))->collection(Option::CERTIFICATE_COLLECTION)
                    ->getUploadedFileNameForStorageUsing(static fn (TemporaryUploadedFile $file, Get $get, ?Option $record): string => app(ReadableFolders::class)->freeName(Option::class, Option::CERTIFICATE_COLLECTION, app(SeoFileName::class)->make((string) ($get('translations.'.app(Locales::class)->default()->code.'.name') ?: $get('value_key')), 'pdf'), $record?->getFirstMedia(Option::CERTIFICATE_COLLECTION)?->getKey()))
                    ->disk(config()->string('media-library.disk_name'))->acceptedFileTypes(['application/pdf'])->maxSize(app(SecuritySettings::class)->uploadFieldLimitKilobytes())->columnSpanFull(),
                LibraryGallery::make('swatch')->label(__('option_swatch.image'))->helperText(__('option_swatch.image_hint'))->collection(Option::SWATCH_COLLECTION)->maxFiles(Option::SINGLE_PICTURE)->columnSpanFull()
                    // The stored name says which value the picture shows, never the camera's name (ICR-39).
                    ->fileNameUsing(static fn (Media $source, Get $get): string => app(SeoFileName::class)->make((string) ($get('value_key') ?: $get('translations.'.app(Locales::class)->default()->code.'.name')), pathinfo($source->file_name, PATHINFO_EXTENSION) ?: 'webp')),
                LibraryGallery::make('scenes')->label(__('wizard_details.scenes'))->helperText(__('wizard_details.scenes_hint'))->collection(Option::SCENE_COLLECTION)->maxFiles(config()->integer('uploads.option_scene_max_files'))->columnSpanFull()
                    ->fileNameUsing(static fn (Media $source, Get $get): string => app(SeoFileName::class)->make(($get('value_key') ?: $get('translations.'.app(Locales::class)->default()->code.'.name')).'-'.bin2hex(random_bytes(3)), pathinfo($source->file_name, PATHINFO_EXTENSION) ?: 'webp')),
                LibraryGallery::make('measure_drawing')->label(__('wizard_details.measure_drawing'))->helperText(__('wizard_details.measure_drawing_hint'))->collection(Option::MEASURE_DRAWING_COLLECTION)->maxFiles(Option::SINGLE_PICTURE)->columnSpanFull()
                    ->fileNameUsing(static fn (Media $source, Get $get): string => app(SeoFileName::class)->make('olcu-'.($get('value_key') ?: $get('translations.'.app(Locales::class)->default()->code.'.name')), pathinfo($source->file_name, PATHINFO_EXTENSION) ?: 'webp')),
            ]),
            TranslationTabs::card(static fn (string $prefix): array => [
                TextInput::make($prefix.'.name')->label(__('admin.catalog.name'))->maxLength(100),
                RichTextField::make($prefix.'.description')->label(__('admin.catalog.description'))->maxLength(2000),
                TextInput::make($prefix.'.lot_note')->label(__('option_swatch.lot_note'))->helperText(__('option_swatch.lot_note_hint'))->maxLength(500),
                TextInput::make($prefix.'.composition')->label(__('wizard_details.composition'))->maxLength(500),
                RichTextField::make($prefix.'.care_text')->label(__('wizard_details.care_text'))->maxLength(1000),
                RichTextField::make($prefix.'.measuring_text')->label(__('wizard_details.measuring_text'))->helperText(__('wizard_details.measuring_text_hint'))->maxLength(2000),
                TextInput::make($prefix.'.tooltip')->label(__('wizard_details.tooltip'))->helperText(__('wizard_details.tooltip_hint'))->maxLength(200),
                TextInput::make($prefix.'.clearance_label')->label(__('wizard_details.clearance_label'))->helperText(__('wizard_details.clearance_label_hint'))->maxLength(200),
            ], requiresMainName: true),
        ]);
    }

    private static function impactNotice(Option $record): ?string
    {
        $impact = app(CatalogImpact::class)->optionValue($record->id);

        return $impact['products'] + $impact['defaults'] === 0 ? null : (string) __('order_ops.catalog.value_impact', $impact);
    }

    /**
     * FYT-25: the shared surcharge of a value may not bring the list price of any product that offers it below zero.
     */
    private static function neverBelowZero(Get $get, ?Option $record): Closure
    {
        return static function (string $attribute, mixed $value, Closure $fail) use ($get, $record): void {
            if (! $record instanceof Option) {
                return;
            }

            $kind = $get('price_adjustment_kind');
            $parsed = $value === null || $value === '' ? 0 : MinorUnitInput::parseSigned((string) $value);
            $percent = $kind === PriceAdjustmentKind::Percent->value;
            $product = app(NegativeSurchargeGuard::class)->brokenProduct([$record->id => ['kind' => $kind instanceof PriceAdjustmentKind ? $kind->value : (string) $kind, 'minor' => $percent ? 0 : $parsed, 'bp' => $percent ? $parsed : null]]);

            if ($product instanceof Product) {
                $fail((string) __('price_entry.below_zero', ['product' => (string) ($product->translated('name', app(Locales::class)->default()->code) ?? $product->public_id)]));
            }
        };
    }

    private function isFabricGroup(): bool
    {
        return $this->optionGroup()->code_key === OptionGroup::FABRIC_CODE;
    }

    private function optionGroup(): OptionGroup
    {
        $group = $this->getOwnerRecord();
        assert($group instanceof OptionGroup);

        return $group;
    }

    private function setActive(string $name, bool $active): BulkAction
    {
        return BulkAction::make($name)->label(__('order_ops.imports.'.$name))->requiresConfirmation()->deselectRecordsAfterCompletion()
            ->visible(static fn (): bool => (bool) Auth::user()?->can('Update:Option'))
            ->action(static function (Collection $records) use ($active): void {
                // Authorize every record before the first write, so a refusal never leaves a half-applied change.
                abort_if($records->contains(static fn (Model $record): bool => ! Auth::user()?->can('update', $record)), 403);
                $records->each(static function (Model $record) use ($active): void {
                    assert($record instanceof Option);
                    $record->update(['is_active' => $active]);
                });
            });
    }

    public function table(Table $table): Table
    {
        return $table
            ->modelLabel((string) __('model_labels.relation.option.one'))
            ->pluralModelLabel((string) __('model_labels.relation.option.many'))
            ->recordTitleAttribute('value_key')
            ->columns([
                // The swatch or fabric card photo (AG-03); the cell is not a link, so the picture is named for screen readers.
                SpatieMediaLibraryImageColumn::make('swatch')->label(__('option_swatch.picture'))->collection(Option::SWATCH_COLLECTION)->limit(1)->imageHeight(40)->disabledClick()
                    ->extraImgAttributes(static fn (Option $record): array => ['alt' => (string) ($record->translated('name', app(Locales::class)->default()->code) ?? $record->value_key)]),
                TextColumn::make('name')->label(__('admin.catalog.name'))->state(static fn (Option $record): string => (string) ($record->translated('name', app(Locales::class)->default()->code) ?? $record->value_key)),
                TextColumn::make('value_key')->label(__('admin.catalog.value_key'))->searchable(),
                TextColumn::make('price_adjustment_kind')->label(__('admin.catalog.price_adjustment_kind')),
                TextColumn::make('surcharge')->label(__('admin.catalog.price_adjustment'))->placeholder('—')->visible(static fn (): bool => (bool) Auth::user()?->can('view_prices'))
                    ->state(static fn (Option $record): ?string => OptionSurchargeText::of($record)),
                ColorColumn::make('colour_hex')->label(__('admin.catalog.colour'))->placeholder('—'),
                MissingLanguagesColumn::make(),
                TextColumn::make('usage')->label(__('order_ops.catalog.used_by'))->numeric()->state(static fn (Option $record): int => (int) $record->getAttribute('usage_count')),
                IconColumn::make('is_active')->label(__('admin.catalog.is_active'))->boolean(),
            ])
            ->filters([TernaryFilter::make('is_active')->label(__('admin.catalog.is_active'))])
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->with(['translations', 'media'])->addSelect(['usage_count' => CatalogImpact::valueUsage()]))
            ->toolbarActions([BulkActionGroup::make([$this->setActive('activate', true), $this->setActive('deactivate', false)])])
            ->headerActions([
                OptionImportActions::import(fn (): OptionGroup => $this->optionGroup()),
                CreateAction::make()
                    ->using(function (array $data, string $model): Model {
                        $translations = is_array($data['translations'] ?? null) ? $data['translations'] : [];
                        unset($data['translations']);

                        $group = $this->getOwnerRecord();
                        assert($group instanceof OptionGroup);
                        $colours = array_values(array_map(intval(...), (array) ($data['colour_ids'] ?? [])));
                        unset($data['colour_ids']);

                        $option = app(OptionWriter::class)->create($group, PriceAdjustmentKind::clearUnused($data), $translations);
                        app(ColourAssignments::class)->ofOption($option, $colours);

                        return $option;
                    }),
            ])
            ->recordActions([
                SampleLabelQrAction::make(fn (): OptionGroup => $this->optionGroup()),
                OptionImportActions::duplicate(fn (): OptionGroup => $this->optionGroup()),
                OptionMaterialMappingAction::make(),
                EditAction::make()
                    ->modalDescription(static fn (Option $record): ?string => self::impactNotice($record))
                    ->mutateRecordDataUsing(function (array $data, Model $record): array {
                        $data['translations'] = $record instanceof Option ? app(OptionWriter::class)->translationsOf($record) : [];
                        $data['colour_ids'] = app(ColourAssignments::class)->idsOfOption($record instanceof Option ? $record : null);

                        return $data;
                    })
                    ->using(function (Model $record, array $data): Model {
                        $translations = is_array($data['translations'] ?? null) ? $data['translations'] : [];
                        unset($data['translations']);

                        assert($record instanceof Option);
                        $colours = array_key_exists('colour_ids', $data) ? array_values(array_map(intval(...), (array) $data['colour_ids'])) : null;
                        unset($data['colour_ids']);
                        app(OptionWriter::class)->update($record, PriceAdjustmentKind::clearUnused($data), $translations);

                        if ($colours !== null) {
                            app(ColourAssignments::class)->ofOption($record, $colours);
                        }

                        return $record;
                    }),
            ]);
    }
}
