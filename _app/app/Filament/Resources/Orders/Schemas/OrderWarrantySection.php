<?php

declare(strict_types=1);

namespace App\Filament\Resources\Orders\Schemas;

use App\Enums\WarrantyComponent;
use App\Models\Order;
use Carbon\CarbonImmutable;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Illuminate\Support\Facades\DB;

/**
 * The warranty records of an order's lines, made at delivery: what a caller asking "is it still under warranty" needs
 * (docs/06-panels/blueprints/admin-warranty-policy.md, R-03). Read only.
 */
final class OrderWarrantySection
{
    public static function make(): Section
    {
        return Section::make(__('order_ops.warranty.order_section'))
            ->visible(static fn (Order $record): bool => DB::table('warranty_registrations')->where('order_id', $record->id)->exists())
            ->schema([
                RepeatableEntry::make('warranty_rows')->hiddenLabel()->contained(false)->columns(5)->maxItemsForProcessing(200)
                    ->state(static fn (Order $record): array => self::rows($record))
                    ->schema([
                        TextEntry::make('product')->label(__('admin.orders.product')),
                        TextEntry::make('component')->label(__('admin.warranty.component')),
                        TextEntry::make('start')->label(__('order_ops.warranty.start')),
                        TextEntry::make('end')->label(__('order_ops.warranty.end'))->badge()->color(static function (TextEntry $component): string {
                            $row = $component->getContainer()->getConstantState();

                            return is_array($row) && ($row['expired'] ?? false) === true ? 'gray' : 'success';
                        }),
                        TextEntry::make('note')->label(__('admin.orders.note'))->placeholder('—'),
                    ]),
            ]);
    }

    /**
     * @return list<array{product: string, component: string, start: string, end: string, expired: bool, note: string|null}>
     */
    private static function rows(Order $order): array
    {
        $format = config()->string('regional.date_format');
        $day = static fn (string $date): string => CarbonImmutable::parse($date)->format($format);

        return array_values(DB::table('warranty_registrations as w')->join('order_items as i', 'i.id', '=', 'w.order_item_id')->where('w.order_id', $order->id)
            ->orderBy('i.line_no')->orderBy('w.component_key')->get(['i.product_title_snapshot', 'w.component_key', 'w.start_date', 'w.end_date', 'w.override_end_date', 'w.override_note'])
            ->map(static function (object $row) use ($day): array {
                $end = (string) ($row->override_end_date ?? $row->end_date);

                return [
                    'product' => (string) $row->product_title_snapshot,
                    'component' => WarrantyComponent::from((string) $row->component_key)->getLabel(),
                    'start' => $day((string) $row->start_date),
                    'end' => $day($end),
                    'expired' => substr($end, 0, 10) < now()->toDateString(),
                    'note' => $row->override_note === null ? null : (string) $row->override_note,
                ];
            })->all());
    }
}
