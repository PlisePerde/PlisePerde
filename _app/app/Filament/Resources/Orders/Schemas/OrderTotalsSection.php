<?php

declare(strict_types=1);

namespace App\Filament\Resources\Orders\Schemas;

use App\Models\Order;
use App\Services\Localization\MoneyFormatter;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Illuminate\Support\Facades\Auth;

/**
 * How the order total is made up (docs/06-panels/blueprints/admin-order.md, M-09). The rows add up to the total by the rule the
 * database enforces: subtotal - discount + net shipping + tax.
 */
final class OrderTotalsSection
{
    /** Rows that are shown even when they are zero. */
    private const array ALWAYS = ['subtotal', 'tax', 'total'];

    public static function make(): Section
    {
        return Section::make(__('order_ops.totals.title'))->columns(3)->visible(static fn (): bool => (bool) Auth::user()?->can('view_prices'))
            ->schema(array_map(self::entry(...), ['subtotal', 'discount', 'shipping', 'tax', 'total', 'cash_on_delivery_fee']));
    }

    private static function entry(string $key): TextEntry
    {
        $minor = static fn (Order $record): int => match ($key) {
            'subtotal' => $record->subtotal_minor,
            'discount' => -$record->discount_minor,
            'shipping' => (int) $record->getAttribute('shipping_net_minor'),
            'tax' => $record->tax_minor,
            'total' => $record->total_minor,
            default => (int) $record->getAttribute('cash_on_delivery_fee_minor'),
        };

        return TextEntry::make('totals_'.$key)->label(__('order_ops.totals.'.$key))
            ->visible(static fn (Order $record): bool => in_array($key, self::ALWAYS, true) || $minor($record) !== 0)
            ->state(static fn (Order $record): string => app(MoneyFormatter::class)->formatMinor($minor($record), $record->currency_code, app()->getLocale()));
    }
}
