<?php

declare(strict_types=1);

namespace App\Filament\Resources\ColourSeries;

use App\Filament\Resources\ColourSeries\Pages\CreateColourSeries;
use App\Filament\Resources\ColourSeries\Pages\EditColourSeries;
use App\Filament\Resources\ColourSeries\Pages\ListColourSeries;
use App\Filament\Schemas\FormLayout;
use App\Filament\Schemas\TranslationTabs;
use App\Filament\Support\AuditedToggleColumn;
use App\Models\ColourSeries;
use App\Services\Catalog\Colours\ColourEditor;
use App\Services\Catalog\ProductCurationOptions;
use App\Services\Localization\Locales;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * The colour series: product pages that are one article in different colours (docs/06-panels/blueprints/admin-colour.md).
 * A series is switched off, never deleted.
 */
final class ColourSeriesResource extends Resource
{
    private const int MOST_MEMBERS = 100;

    #[\Override]
    protected static ?string $model = ColourSeries::class;

    #[\Override]
    protected static ?string $slug = 'colour-series';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return FormLayout::split($schema, [
            TranslationTabs::card(static fn (string $prefix): array => [
                TextInput::make($prefix.'.name')->label(__('colours.series.name'))->helperText(__('colours.series.name_hint'))->maxLength(150),
                Textarea::make($prefix.'.description')->label(__('colours.series.description'))->maxLength(1000)->rows(3),
            ], requiresMainName: true),
            FormLayout::card(__('colours.series.members'), [
                Select::make('product_ids')->label(__('colours.series.products'))->helperText(__('colours.series.products_hint'))
                    ->multiple()->searchable()->native(false)->maxItems(self::MOST_MEMBERS)->columnSpanFull()
                    ->getSearchResultsUsing(static fn (string $search, ?ColourSeries $record): array => array_diff_key(app(ProductCurationOptions::class)->search($search, null), array_flip(self::takenByOthers($record))))
                    ->getOptionLabelsUsing(static fn (array $values): array => app(ProductCurationOptions::class)->labels(array_values(array_map(intval(...), $values)))),
            ]),
        ], [
            FormLayout::aside(__('form_layout.cards.status'), [
                TextInput::make('code_key')->label(__('colours.fields.code'))->helperText(__('admin.catalog.code_key_hint'))
                    ->required()->maxLength(40)->regex('/^[a-z0-9_]+$/')->unique(ignoreRecord: true)
                    ->disabled(static fn (?ColourSeries $record): bool => $record instanceof ColourSeries)
                    ->dehydrated(static fn (?ColourSeries $record): bool => ! $record instanceof ColourSeries),
                Toggle::make('is_active')->label(__('colours.fields.active'))->default(true),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label(__('colours.series.name'))->state(static fn (ColourSeries $record): string => (string) ($record->translated('name', app(Locales::class)->default()->code) ?? $record->code_key)),
                TextColumn::make('code_key')->label(__('colours.fields.code'))->searchable(),
                TextColumn::make('members')->label(__('colours.series.count'))->numeric()->state(static fn (ColourSeries $record): int => (int) $record->getAttribute('member_count')),
                AuditedToggleColumn::make('is_active', __('colours.fields.active'), 'content', 'colour_series_toggled'),
            ])
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->with('translations')
                ->addSelect(['member_count' => DB::table('colour_series_products')->selectRaw('count(*)')->whereColumn('colour_series_products.colour_series_id', 'colour_series.id')]))
            ->defaultSort('code_key')
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListColourSeries::route('/'),
            'create' => CreateColourSeries::route('/create'),
            'edit' => EditColourSeries::route('/{record}/edit'),
        ];
    }

    public static function getModelLabel(): string
    {
        return __('model_labels.colour_series');
    }

    public static function getPluralModelLabel(): string
    {
        return __('colours.series.title');
    }

    /**
     * @return array<string, mixed> the state the edit form starts from
     */
    public static function stateOf(ColourSeries $series): array
    {
        return [
            'code_key' => $series->code_key,
            'is_active' => $series->is_active,
            'translations' => app(ColourEditor::class)->textsOf($series),
            'product_ids' => DB::table('colour_series_products')->where('colour_series_id', $series->id)->orderBy('id')->pluck('product_id')->map(intval(...))->all(),
        ];
    }

    /**
     * @return list<int>
     */
    private static function takenByOthers(?ColourSeries $series): array
    {
        return array_values(DB::table('colour_series_products')->when($series instanceof ColourSeries, static fn ($query) => $query->where('colour_series_id', '<>', $series?->id))->pluck('product_id')->map(intval(...))->all());
    }
}
