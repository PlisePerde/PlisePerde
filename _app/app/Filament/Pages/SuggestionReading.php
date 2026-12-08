<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Support\PanelMoney;
use App\Services\Inventory\MaterialQuantity;

/**
 * A suggestion in words: what the quantity is made of and what it would cost at the offered price
 * (docs/06-panels/blueprints/admin-purchasing.md, AM-03).
 */
final class SuggestionReading
{
    /**
     * @param  array{unit: string, base: int, lead_use: int, backorder: int, available: int, on_order: int, shortage: int, rounded: bool}  $item
     */
    public static function reason(array $item): string
    {
        $quantity = static fn (int $value): string => MaterialQuantity::format($value, $item['unit']);
        $parts = [__('order_ops.suggestions.base', ['quantity' => $quantity($item['base'])])];

        if ($item['lead_use'] > 0) {
            $parts[] = __('order_ops.suggestions.lead_use', ['quantity' => $quantity($item['lead_use'])]);
        }

        if ($item['backorder'] > 0) {
            $parts[] = __('order_ops.suggestions.backorder', ['quantity' => $quantity($item['backorder'])]);
        }

        $text = implode(' + ', array_map(strval(...), $parts)).' '.__('order_ops.suggestions.minus', ['available' => $quantity($item['available']), 'on_order' => $quantity($item['on_order']), 'shortage' => $quantity($item['shortage'])]);

        return $item['rounded'] ? $text.' '.__('order_ops.suggestions.rounded') : $text;
    }

    public static function amount(int $minor, string $currency): string
    {
        return PanelMoney::format($minor, $currency);
    }

    /**
     * The supplier's estimated total, one figure per currency.
     *
     * @param  list<array{estimate_minor: int, currency_code: string}>  $items
     */
    public static function total(array $items): string
    {
        $totals = [];

        foreach ($items as $item) {
            $totals[$item['currency_code']] = ($totals[$item['currency_code']] ?? 0) + $item['estimate_minor'];
        }

        return (string) __('order_ops.suggestions.total', ['total' => implode(' + ', array_map(self::amount(...), $totals, array_keys($totals)))]);
    }
}
