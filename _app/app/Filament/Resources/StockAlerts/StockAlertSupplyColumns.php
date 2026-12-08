<?php

declare(strict_types=1);

namespace App\Filament\Resources\StockAlerts;

use App\Models\StockAlert;
use App\Services\Inventory\MaterialQuantity;
use App\Services\Purchasing\MaterialSupplyStatus;
use Carbon\CarbonImmutable;
use Filament\Tables\Columns\TextColumn;

/**
 * What already covers an alert: goods on the way, customers waiting and the usual supplier (AW-03).
 */
final class StockAlertSupplyColumns
{
    /**
     * @return list<TextColumn>
     */
    public static function make(): array
    {
        $supply = app(MaterialSupplyStatus::class);
        $quantity = static fn (StockAlert $record, int $value): ?string => $value > 0 ? MaterialQuantity::format($value, (string) $record->getAttribute('material_unit')) : null;
        $of = static fn (StockAlert $record): array => $supply->of((int) $record->getAttribute('material_id'));

        return [
            TextColumn::make('on_order')->label(__('order_ops.stock.on_order'))->badge()->color('info')->placeholder('—')
                ->state(static function (StockAlert $record) use ($of, $quantity): ?string {
                    $status = $of($record);
                    $text = $quantity($record, $status['on_order']);

                    return $text === null || $status['expected'] === null ? $text : $text.' · '.CarbonImmutable::parse($status['expected'])->format(config()->string('regional.date_format'));
                }),
            TextColumn::make('waiting')->label(__('order_ops.stock.waiting'))->color('warning')->placeholder('—')
                ->state(static fn (StockAlert $record): ?string => $quantity($record, $of($record)['waiting'])),
            TextColumn::make('supplier')->label(__('order_ops.stock.supplier'))->placeholder('—')->toggleable()
                ->state(static function (StockAlert $record) use ($of): ?string {
                    $status = $of($record);

                    return $status['supplier'] === null || $status['lead_days'] === null ? $status['supplier'] : $status['supplier'].' · '.__('order_ops.suggestions.lead_days', ['days' => $status['lead_days']]);
                }),
        ];
    }
}
