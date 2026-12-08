<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProductionCapacities;

use App\Filament\Resources\ProductionCapacities\Pages\CreateProductionCapacity;
use App\Filament\Resources\ProductionCapacities\Pages\EditProductionCapacity;
use App\Filament\Resources\ProductionCapacities\Pages\ListProductionCapacities;
use App\Filament\Schemas\FormLayout;
use App\Models\ProductionCapacity;
use App\Rules\CapacityPeriodIsFree;
use App\Services\Localization\ShopClock;
use App\ValueObjects\Dimensions;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * The weekly production capacity template at /admin/production-capacity/ (docs/06-panels/blueprints/admin-work-calendar.md).
 * A weekday with 0 units is a non-working day. The area limit is typed in m² and stored in mm².
 */
final class ProductionCapacityResource extends Resource
{
    #[\Override]
    protected static ?string $model = ProductionCapacity::class;

    #[\Override]
    protected static ?string $slug = 'production-capacity';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    public static function form(Schema $schema): Schema
    {
        return FormLayout::single($schema, [
            FormLayout::card(__('form_layout.cards.limits'), [
                Select::make('capacity_key')->label(__('admin.calendar.capacity_key'))->required()->default(config()->string('production.default_capacity_key'))->options(static fn (): array => self::lineOptions()),
                Select::make('weekday')->label(__('admin.calendar.weekday'))->required()->options(self::weekdays())
                    ->rule(static fn (Get $get, ?ProductionCapacity $record): CapacityPeriodIsFree => new CapacityPeriodIsFree($get('capacity_key'), $get('valid_from'), $get('valid_until'), $record?->id)),
                TextInput::make('max_units')->label(__('admin.calendar.max_units'))->required()->integer()->minValue(0)->helperText(__('small_hints.capacity_units')),
                TextInput::make('max_area_mm2')->label(__('admin.calendar.max_area'))->required()->numeric()->minValue(0)->helperText(__('small_hints.no_area_limit'))
                    ->rule('regex:/^\d+(\.\d{1,6})?$/')
                    ->formatStateUsing(static fn (mixed $state): ?string => $state === null ? null : self::squareMetres((int) $state, '.'))
                    ->dehydrateStateUsing(static fn (mixed $state): int => self::toSquareMillimetres((string) $state)),
            ]),
            FormLayout::card(__('form_layout.cards.schedule'), [
                DatePicker::make('valid_from')->label(__('admin.calendar.valid_from'))->required(),
                DatePicker::make('valid_until')->label(__('admin.calendar.valid_until'))->afterOrEqual('valid_from'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('capacity_key')->label(__('admin.calendar.capacity_key'))->badge()->formatStateUsing(static fn (string $state): string => self::lineLabel($state)),
                TextColumn::make('weekday')->label(__('admin.calendar.weekday'))->formatStateUsing(static fn (int $state): string => self::weekdays()[$state] ?? (string) $state)->sortable(),
                TextColumn::make('max_units')->label(__('admin.calendar.max_units')),
                TextColumn::make('max_area_mm2')->label(__('admin.calendar.max_area'))->formatStateUsing(static fn (int $state): string => $state <= 0 ? (string) __('small_hints.unlimited') : self::squareMetres($state, ',').' m²'),
                TextColumn::make('valid_from')->label(__('admin.calendar.valid_from'))->date(),
                TextColumn::make('valid_until')->label(__('admin.calendar.valid_until'))->date()->placeholder('—'),
            ])
            ->defaultSort('weekday')
            ->filters([
                SelectFilter::make('capacity_key')->label(__('admin.calendar.capacity_key'))->options(static fn (): array => self::lineOptions()),
                SelectFilter::make('weekday')->label(__('admin.calendar.weekday'))->options(self::weekdays()),
            ])
            ->recordActions([
                EditAction::make()->visible(static fn (ProductionCapacity $record): bool => ! self::isExpired($record)),
                DeleteAction::make()->visible(static fn (ProductionCapacity $record): bool => ! self::hasStarted($record))->after(static fn () => ReplanNotice::send()),
            ]);
    }

    /**
     * A period that is over already shaped the plan; it is history and stays as it was.
     */
    public static function isExpired(ProductionCapacity $capacity): bool
    {
        $until = $capacity->getRawOriginal('valid_until');

        return $until !== null && substr((string) $until, 0, 10) < app(ShopClock::class)->today();
    }

    public static function hasStarted(ProductionCapacity $capacity): bool
    {
        return substr((string) $capacity->getRawOriginal('valid_from'), 0, 10) < app(ShopClock::class)->today();
    }

    /**
     * @return array<string, string>
     */
    public static function lineOptions(): array
    {
        return collect(config()->array('production.capacity_keys'))->mapWithKeys(static fn (string $key): array => [$key => self::lineLabel($key)])->all();
    }

    /**
     * A workshop line added to `production.capacity_keys` shows its key until it gets a name in the language file, never a raw
     * translation key.
     */
    private static function lineLabel(string $key): string
    {
        return trans()->has('admin.calendar.lines.'.$key) ? (string) __('admin.calendar.lines.'.$key) : $key;
    }

    /**
     * "1.5" m² as 1 500 000 mm² with integer maths only (a float would round the area).
     */
    public static function toSquareMillimetres(string $squareMetres): int
    {
        [$whole, $fraction] = array_pad(explode('.', trim($squareMetres), 2), 2, '');

        return (int) $whole * Dimensions::MM2_PER_M2 + (int) str_pad(substr($fraction, 0, 6), 6, '0');
    }

    /**
     * mm² as m² text without trailing zeros (exact: the six decimals are the remainder of the division).
     */
    private static function squareMetres(int $squareMillimetres, string $decimalSeparator): string
    {
        $fraction = rtrim(str_pad((string) ($squareMillimetres % Dimensions::MM2_PER_M2), 6, '0', STR_PAD_LEFT), '0');

        return intdiv($squareMillimetres, Dimensions::MM2_PER_M2).($fraction === '' ? '' : $decimalSeparator.$fraction);
    }

    /**
     * @return array<int, string>
     */
    private static function weekdays(): array
    {
        return [1 => __('admin.calendar.weekdays.1'), 2 => __('admin.calendar.weekdays.2'), 3 => __('admin.calendar.weekdays.3'), 4 => __('admin.calendar.weekdays.4'), 5 => __('admin.calendar.weekdays.5'), 6 => __('admin.calendar.weekdays.6'), 7 => __('admin.calendar.weekdays.7')];
    }

    public static function getPages(): array
    {
        return ['index' => ListProductionCapacities::route('/'), 'create' => CreateProductionCapacity::route('/create'), 'edit' => EditProductionCapacity::route('/{record}/edit')];
    }

    public static function getModelLabel(): string
    {
        return __('admin.calendar.capacity');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.calendar.capacities');
    }
}
