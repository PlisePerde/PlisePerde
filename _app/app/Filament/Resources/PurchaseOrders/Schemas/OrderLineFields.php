<?php

declare(strict_types=1);

namespace App\Filament\Resources\PurchaseOrders\Schemas;

use App\Enums\MaterialUnit;
use App\Filament\Schemas\QuantityInput;
use App\Filament\Support\CatalogOptions;
use Carbon\CarbonImmutable;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;

/**
 * The delivery day and the lines of a purchase order, shared by the new order and the draft correction
 * (docs/06-panels/blueprints/admin-purchasing.md).
 */
final class OrderLineFields
{
    /**
     * @return array{0: DatePicker, 1: Repeater}
     */
    public static function make(?int $supplierId = null): array
    {
        // A new order reads the supplier typed above the lines; a draft correction keeps the supplier it was written for.
        $supplier = static fn (Get $get): ?int => $supplierId ?? (filled($get('../../supplier_id')) ? (int) $get('../../supplier_id') : null);

        $limit = config()->integer('panel_limits.purchase_orders.max_lines');

        return [
            DatePicker::make('expected_date')->label(__('admin.purchasing.expected'))->helperText(__('admin_operations.purchase.expected_hint'))->minDate(static fn (): CarbonImmutable => CarbonImmutable::today()),
            Repeater::make('lines')->label(__('admin.purchasing.lines'))->required()->minItems(1)->maxItems($limit)->maxItemsForProcessing($limit)->schema([
                Select::make('material_id')->label(__('admin.materials.code'))->required()->live()->searchable()->helperText(__('admin_operations.purchase.material_hint'))
                    ->options(static fn (Get $get): array => CatalogOptions::purchasable($supplier($get), ''))->getSearchResultsUsing(static fn (string $search, Get $get): array => CatalogOptions::purchasable($supplier($get), $search))->getOptionLabelUsing(static fn (mixed $value): ?string => CatalogOptions::purchasableLabel($value)),
                QuantityInput::base(TextInput::make('quantity')->label(__('admin.materials.quantity'))->required()->integer()->minValue(1)->maxValue(config()->integer('inventory.max_quantity')), static fn (Get $get): ?MaterialUnit => QuantityInput::ofMaterial($get('material_id'))),
                DatePicker::make('expected_date')->label(__('admin_operations.purchase.line_expected'))->minDate(static fn (): CarbonImmutable => CarbonImmutable::today()),
            ])->columns(3),
        ];
    }

    /**
     * The typed lines as the service takes them: one quantity and at most one day per material.
     *
     * @param  array<string, mixed>  $data
     * @return array{quantities: array<int, int>, dates: array<int, string>, expected: string|null}
     */
    public static function read(array $data): array
    {
        $quantities = [];
        $dates = [];

        foreach ((array) $data['lines'] as $line) {
            $quantities[(int) $line['material_id']] = ($quantities[(int) $line['material_id']] ?? 0) + (int) $line['quantity'];

            if (filled($line['expected_date'] ?? null)) {
                $dates[(int) $line['material_id']] = substr((string) $line['expected_date'], 0, 10);
            }
        }

        return ['quantities' => $quantities, 'dates' => $dates, 'expected' => filled($data['expected_date'] ?? null) ? substr((string) $data['expected_date'], 0, 10) : null];
    }
}
