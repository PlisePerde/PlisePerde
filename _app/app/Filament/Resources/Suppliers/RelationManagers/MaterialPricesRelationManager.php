<?php

declare(strict_types=1);

namespace App\Filament\Resources\Suppliers\RelationManagers;

use App\Enums\MaterialUnit;
use App\Filament\Schemas\MinorUnitInput;
use App\Filament\Schemas\QuantityInput;
use App\Filament\Support\CatalogOptions;
use App\Filament\Support\MissingPrerequisite;
use App\Filament\Support\RowLookup;
use App\Models\Supplier;
use App\Models\SupplierMaterial;
use App\Services\Audit\AuditLogger;
use App\Services\Inventory\MaterialQuantity;
use App\Services\Inventory\MaterialUnits;
use App\Services\Purchasing\MarginAlert;
use App\Services\Purchasing\SupplierPriceWriter;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Unique;

/**
 * The supplier's purchase price list: price of price_unit_qty units of each material, in the supplier currency.
 * Every price change is written to the audit log with old and new values, which is the price history (T-3.2.02).
 */
final class MaterialPricesRelationManager extends RelationManager
{
    #[\Override]
    protected static string $relationship = 'materialPrices';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin.purchasing.price_list');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            MissingPrerequisite::material()->visible(static fn (): bool => ! MissingPrerequisite::hasMaterial()),
            Select::make('material_id')->label(__('admin.purchasing.price_material'))->required()->searchable()
                ->options(static fn (): array => CatalogOptions::materials(''))->getSearchResultsUsing(static fn (string $search): array => CatalogOptions::materials($search))->getOptionLabelUsing(static fn (mixed $value): ?string => CatalogOptions::materialLabel($value))
                ->live()
                ->disabled(static fn (?SupplierMaterial $record): bool => $record instanceof SupplierMaterial)->dehydrated(static fn (?SupplierMaterial $record): bool => ! $record instanceof SupplierMaterial)
                ->unique(table: 'supplier_materials', column: 'material_id', modifyRuleUsing: fn (Unique $rule): Unique => $rule->where('supplier_id', $this->getOwnerRecord()->getKey())),
            TextInput::make('supplier_sku')->label(__('admin.purchasing.price_sku'))->maxLength(64),
            MinorUnitInput::make('unit_price_minor')->label(__('admin.purchasing.price_value'))->required(),
            QuantityInput::readable(TextInput::make('price_unit_qty')->label(__('admin.purchasing.price_unit_qty'))->helperText(__('admin.purchasing.price_unit_qty_hint'))->required(), $this->formUnit(...)),
            TextInput::make('lead_days')->label(__('admin.purchasing.price_lead_days'))->suffix(__('units.days'))->integer()->minValue(0)->maxValue(365),
            QuantityInput::readable(TextInput::make('min_order_qty')->label(__('admin.purchasing.price_min_order'))->helperText(__('admin.purchasing.readable_unit_hint')), $this->formUnit(...)),
            QuantityInput::readable(TextInput::make('pack_qty')->label(__('admin_operations.supplier.pack_qty'))->helperText(__('admin_operations.supplier.pack_qty_hint')), $this->formUnit(...)),
            Toggle::make('is_preferred')->label(__('admin.purchasing.price_preferred')),
        ])->columns(2);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modelLabel((string) __('model_labels.relation.material_price.one'))
            ->pluralModelLabel((string) __('model_labels.relation.material_price.many'))
            ->recordTitleAttribute('supplier_sku')
            ->columns([
                TextColumn::make('material')->label(__('admin.purchasing.price_material'))->state(static fn (SupplierMaterial $record): string => (string) $record->getAttribute('material_name')),
                TextColumn::make('supplier_sku')->label(__('admin.purchasing.price_sku')),
                // Purchase prices are a cost figure: only view_costs sees them (SAT-33).
                TextColumn::make('price')->label(__('admin.purchasing.price_value'))->visible(static fn (): bool => self::maySeeCosts())->state(static fn (SupplierMaterial $record): string => MinorUnitInput::format($record->unit_price_minor).' '.$record->currency_code.' / '.self::quantity($record->material_id, $record->price_unit_qty)),
                TextColumn::make('lead_days')->label(__('admin.purchasing.price_lead_days')),
                IconColumn::make('is_preferred')->label(__('admin.purchasing.price_preferred'))->boolean(),
            ])
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->addSelect(['material_name' => RowLookup::value('materials', 'name', 'supplier_materials', 'material_id')]))
            ->defaultSort('id')
            ->headerActions([
                // The form carries the purchase price, so opening it needs view_costs too (SAT-33).
                CreateAction::make()->visible(static fn (): bool => self::maySeeCosts())->using(function (array $data): Model {
                    $supplier = $this->supplier();
                    $price = new SupplierMaterial($data + ['supplier_id' => $supplier->id, 'currency_code' => $supplier->currency_code]);
                    app(SupplierPriceWriter::class)->create($price);
                    $this->audit('price_created', $price, null);
                    app(MarginAlert::class)->afterPriceChange(null, ['unit_price_minor' => $price->unit_price_minor, 'price_unit_qty' => $price->price_unit_qty]);

                    return $price;
                }),
            ])
            ->recordActions([
                EditAction::make()->visible(static fn (): bool => self::maySeeCosts())->using(function (Model $record, array $data): Model {
                    assert($record instanceof SupplierMaterial);
                    $before = ['unit_price_minor' => $record->unit_price_minor, 'price_unit_qty' => $record->price_unit_qty];
                    app(SupplierPriceWriter::class)->update($record, $data);

                    if ($before !== ['unit_price_minor' => $record->unit_price_minor, 'price_unit_qty' => $record->price_unit_qty]) {
                        $this->audit('price_changed', $record, $before);
                        app(MarginAlert::class)->afterPriceChange($before, ['unit_price_minor' => $record->unit_price_minor, 'price_unit_qty' => $record->price_unit_qty]);
                    }

                    return $record;
                }),
                DeleteAction::make()->visible(static fn (): bool => self::maySeeCosts())->after(function (Model $record): void {
                    assert($record instanceof SupplierMaterial);
                    $this->audit('price_deleted', $record, ['unit_price_minor' => $record->unit_price_minor, 'price_unit_qty' => $record->price_unit_qty]);
                }),
            ]);
    }

    private function formUnit(Get $get, ?SupplierMaterial $record): ?MaterialUnit
    {
        return QuantityInput::ofMaterial($record instanceof SupplierMaterial ? $record->material_id : $get('material_id'));
    }

    private static function quantity(int $materialId, int $quantity): string
    {
        $unit = app(MaterialUnits::class)->of($materialId);

        return $unit === null ? (string) $quantity : MaterialQuantity::format($quantity, $unit);
    }

    private static function maySeeCosts(): bool
    {
        return (bool) Auth::user()?->can('view_costs');
    }

    private function supplier(): Supplier
    {
        $owner = $this->getOwnerRecord();
        assert($owner instanceof Supplier);

        return $owner;
    }

    /**
     * @param  array<string, int>|null  $before
     */
    private function audit(string $event, SupplierMaterial $price, ?array $before): void
    {
        app(AuditLogger::class)->record('purchasing', $event, 'Supplier price '.$event, [
            'supplier_id' => $price->supplier_id, 'material_id' => $price->material_id, 'currency' => $price->currency_code,
            'old' => $before, 'new' => ['unit_price_minor' => $price->unit_price_minor, 'price_unit_qty' => $price->price_unit_qty],
        ], $price);
    }
}
