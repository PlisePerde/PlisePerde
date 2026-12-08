<?php

declare(strict_types=1);

namespace App\Filament\Resources\Materials;

use App\Enums\MaterialKind;
use App\Enums\MaterialUnit;
use App\Filament\Resources\Materials\Actions\StockAdjustmentAction;
use App\Filament\Resources\Materials\Pages\CreateMaterial;
use App\Filament\Resources\Materials\Pages\EditMaterial;
use App\Filament\Resources\Materials\Pages\ListMaterials;
use App\Filament\Schemas\EnumOptions;
use App\Filament\Schemas\FormLayout;
use App\Filament\Schemas\MinorUnitInput;
use App\Filament\Schemas\QuantityInput;
use App\Models\Material;
use App\Services\Catalog\SkuNormalizer;
use App\Services\Inventory\MaterialQuantity;
use App\Services\Inventory\MaterialUsage;
use App\Services\Inventory\StockThresholds;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

/**
 * Material cards. Stock changes only through the ledger: the adjust action writes a movement, it never edits a level
 * (docs/06-panels/blueprints/admin-material.md, SIP-03, SIP-04).
 */
final class MaterialResource extends Resource
{
    private const int WHOLE_BP = 10000;

    /**
     * The available quantity as a correlated subselect, so a filter works on the count query too (which drops the list's added columns).
     */
    private const string AVAILABLE_SQL = '(select coalesce(on_hand_qty, 0) - coalesce(reserved_qty, 0) from inventory_levels where inventory_levels.material_id = materials.id)';

    #[\Override]
    protected static ?string $model = Material::class;

    #[\Override]
    protected static ?string $slug = 'material';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    /**
     * The unit chosen in the form, or the stored one when the field is locked.
     */
    private static function formUnit(Get $get, ?Material $record): mixed
    {
        return $get('unit') ?? $record?->unit;
    }

    public static function form(Schema $schema): Schema
    {
        return FormLayout::split($schema, [
            FormLayout::card(__('form_layout.cards.general'), [
                TextInput::make('code_key')->label(__('admin.materials.code'))->required()->live(onBlur: true)->afterStateUpdated(static fn (?string $state, Set $set): mixed => $set('code_key', SkuNormalizer::fold((string) $state)))->maxLength(64)->regex(SkuNormalizer::PATTERN)->helperText(__('admin.materials.code_hint'))->unique(ignoreRecord: true)
                    ->disabled(static fn (?Material $record): bool => $record instanceof Material)
                    ->dehydrated(static fn (?Material $record): bool => ! $record instanceof Material),
                TextInput::make('name')->label(__('admin.materials.name'))->required()->maxLength(255),
                Select::make('kind')->label(__('admin.materials.kind'))->required()->live()->options(EnumOptions::for(MaterialKind::class)),
                Select::make('unit')->label(__('admin.materials.unit'))->required()->live()
                    ->options(collect(MaterialUnit::cases())->mapWithKeys(static fn (MaterialUnit $unit): array => [$unit->value => __('admin.materials.units.'.$unit->value)])->all())
                    ->disabled(static fn (?Material $record): bool => self::unitIsLocked($record))
                    ->dehydrated(static fn (?Material $record): bool => ! self::unitIsLocked($record)),
                TextInput::make('roll_width_mm')->label(__('admin.materials.roll_width'))->integer()->minValue(1)->visible(static fn (Get $get): bool => $get('kind') === MaterialKind::Fabric->value),
                MinorUnitInput::percent('default_waste_bp')->label(__('order_ops.material.waste_percent'))->suffix('%')->default('0')->required()
                    ->rule(static fn (): Closure => static function (string $attribute, mixed $value, Closure $fail): void {
                        if (is_scalar($value) && preg_match(MinorUnitInput::PATTERN, (string) $value) === 1 && MinorUnitInput::parse((string) $value) > self::WHOLE_BP) {
                            $fail((string) __('order_ops.material.waste_range'));
                        }
                    }),
            ]),
            FormLayout::card(__('form_layout.cards.stock_levels'), [
                QuantityInput::base(TextInput::make('reorder_level_qty')->label(__('admin_operations.material.reorder_level'))->integer()->minValue(0)
                    ->rule(static fn (Get $get): Closure => static function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                        // A target below the low-stock threshold would make every purchase suggestion stop short of the alert level (B-014).
                        $low = $get('low_stock_threshold_qty');

                        if (is_numeric($value) && is_numeric($low) && (int) $value > 0 && (int) $value < (int) $low) {
                            $fail((string) __('admin_operations.material.reorder_below_threshold'));
                        }
                    }), self::formUnit(...), (string) __('admin_operations.material.reorder_level_hint')),
                QuantityInput::base(TextInput::make('low_stock_threshold_qty')->label(__('admin.materials.low_threshold'))->integer()->minValue(0), self::formUnit(...)),
                QuantityInput::base(TextInput::make('critical_stock_threshold_qty')->label(__('admin.materials.critical_threshold'))->integer()->minValue(0)->lte('low_stock_threshold_qty'), self::formUnit(...)),
            ]),
        ], [
            FormLayout::aside(__('form_layout.cards.status'), [
                Toggle::make('is_active')->label(__('admin.materials.active'))->default(true)->live(),
                Toggle::make('has_lot_tracking')->label(__('admin.materials.lot_tracking')),
                Callout::make(__('order_ops.material.deactivate'))->warning()->columnSpanFull()->description(__('order_ops.material.deactivate_hint'))
                    ->visible(static fn (Get $get, ?Material $record): bool => $record instanceof Material && ! $get('is_active') && app(MaterialUsage::class)->isInUse($record->id)),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->addSelect([
                'on_hand_qty' => self::levelColumn('on_hand_qty'),
                'reserved_qty' => self::levelColumn('reserved_qty'),
            ]))
            ->columns([
                TextColumn::make('code_key')->label(__('admin.materials.code'))->searchable(),
                TextColumn::make('name')->label(__('admin.materials.name'))->searchable(),
                TextColumn::make('kind')->label(__('admin.materials.kind'))->badge()->formatStateUsing(static fn (string $state): string => __('admin.materials.kinds.'.$state)),
                TextColumn::make('unit')->label(__('admin.materials.unit'))->formatStateUsing(static fn (MaterialUnit $state): string => __('admin.materials.units.'.$state->value)),
                TextColumn::make('on_hand')->label(__('admin.materials.on_hand'))->state(static fn (Material $record): int => (int) $record->getAttributeValue('on_hand_qty'))
                    ->formatStateUsing(static fn (int $state, Material $record): string => MaterialQuantity::format($state, $record->unit))
                    ->sortable(query: static fn (Builder $query, string $direction): Builder => $query->orderBy('on_hand_qty', $direction === 'desc' ? 'desc' : 'asc')),
                TextColumn::make('reserved')->label(__('admin.materials.reserved'))->state(static fn (Material $record): int => (int) $record->getAttributeValue('reserved_qty'))
                    ->formatStateUsing(static fn (int $state, Material $record): string => MaterialQuantity::format($state, $record->unit))
                    ->sortable(query: static fn (Builder $query, string $direction): Builder => $query->orderBy('reserved_qty', $direction === 'desc' ? 'desc' : 'asc')),
                TextColumn::make('available')->label(__('admin.materials.available'))->state(static fn (Material $record): int => self::available($record))
                    ->formatStateUsing(static fn (int $state, Material $record): string => MaterialQuantity::format($state, $record->unit))
                    ->color(static fn (Material $record): ?string => self::stockColor($record))
                    ->sortable(query: static fn (Builder $query, string $direction): Builder => $query->orderByRaw(self::AVAILABLE_SQL.($direction === 'desc' ? ' desc' : ' asc'))),
                IconColumn::make('is_active')->label(__('admin.materials.active'))->boolean(),
            ])
            ->defaultSort('code_key')
            ->filters([
                SelectFilter::make('kind')->label(__('admin.materials.kind'))->options(EnumOptions::for(MaterialKind::class)),
                TernaryFilter::make('is_active')->label(__('admin.materials.active')),
                TernaryFilter::make('low_stock')->label(__('admin_queue_tables.low_stock'))->queries(
                    true: static fn (Builder $query): Builder => self::whereLow($query),
                    false: static fn (Builder $query): Builder => $query->whereNotIn('materials.id', self::whereLow(Material::query())->select('materials.id')),
                    blank: static fn (Builder $query): Builder => $query,
                ),
            ])
            ->recordActions([EditAction::make(), self::adjustAction()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMaterials::route('/'),
            'create' => CreateMaterial::route('/create'),
            'edit' => EditMaterial::route('/{record}/edit'),
        ];
    }

    public static function getModelLabel(): string
    {
        return __('model_labels.material');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.materials.title');
    }

    private static function available(Material $record): int
    {
        return (int) $record->getAttributeValue('on_hand_qty') - (int) $record->getAttributeValue('reserved_qty');
    }

    private static function stockColor(Material $record): ?string
    {
        $available = self::available($record);
        $low = app(StockThresholds::class)->low($record->low_stock_threshold_qty);
        $critical = app(StockThresholds::class)->critical($record->critical_stock_threshold_qty, $low);

        return match (true) {
            $critical !== null && $available <= $critical => 'danger',
            $low !== null && $available <= $low => 'warning',
            default => null,
        };
    }

    /**
     * Materials at or below the threshold in force: their own, else the shared one (STK-37).
     *
     * @param  Builder<Material>  $query
     * @return Builder<Material>
     */
    private static function whereLow(Builder $query): Builder
    {
        $shared = app(StockThresholds::class)->sharedLow();

        return $shared === null
            ? $query->whereNotNull('low_stock_threshold_qty')->whereRaw(self::AVAILABLE_SQL.' <= low_stock_threshold_qty')
            : $query->whereRaw(self::AVAILABLE_SQL.' <= coalesce(low_stock_threshold_qty, ?)', [$shared]);
    }

    /**
     * One level column of the material as a subselect, so the three stock columns of a page cost one query between them.
     */
    private static function levelColumn(string $column): QueryBuilder
    {
        return DB::table('inventory_levels')->select($column)->whereColumn('inventory_levels.material_id', 'materials.id')->limit(1);
    }

    /**
     * The unit cannot change once the material has a movement; the server drops the field too, so a tampered request cannot write it.
     */
    private static function unitIsLocked(?Material $record): bool
    {
        return $record instanceof Material && DB::table('inventory_movements')->where('material_id', $record->id)->exists();
    }

    private static function adjustAction(): Action
    {
        return StockAdjustmentAction::make();
    }
}
