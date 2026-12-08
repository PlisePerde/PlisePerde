<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shipments;

use App\Enums\ShipmentStatus;
use App\Filament\Support\PanelMoney;
use App\Models\Activity;
use App\Models\Shipment;
use App\Services\Localization\ShopClock;
use App\Services\Shipping\RateTierForm;
use App\Services\Shipping\ShipmentEventLog;
use Carbon\CarbonImmutable;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * What is in the parcel, how big it is, when it moved and what staff did to it
 * (docs/06-panels/blueprints/admin-shipment.md, Q-03). The tracking history comes from shipment_events.
 */
final class ShipmentDetails
{
    public static function configure(Schema $schema): Schema
    {
        $number = static fn (string $key): TextEntry => TextEntry::make($key)->label(__('order_ops.shipments.'.$key))->placeholder('—')
            ->state(static fn (Shipment $record): ?string => $record->getAttribute($key) === null ? null : (string) $record->getAttribute($key));

        return $schema->columns(1)->components([
            Section::make(__('order_ops.shipments.parcel'))->columns(3)->schema([
                TextEntry::make('size')->label(__('order_ops.shipments.size'))->placeholder('—')
                    ->state(static fn (Shipment $record): ?string => $record->getAttribute('length_mm') === null ? null : $record->getAttribute('length_mm').' × '.$record->getAttribute('width_mm').' × '.$record->getAttribute('height_mm').' mm'),
                $number('weight_g'),
                TextEntry::make('desi')->label(__('order_ops.shipments.desi'))->placeholder('—')
                    ->state(static fn (Shipment $record): ?string => $record->getAttribute('desi_milli') === null ? null : RateTierForm::fromMilli((int) $record->getAttribute('desi_milli'))),
                TextEntry::make('volumetric')->label(__('order_ops.shipments.volumetric'))->placeholder('—')
                    ->state(static fn (Shipment $record): ?string => self::volumetricWeight($record)),
                TextEntry::make('cost')->label(__('order_ops.shipments.cost'))->placeholder('—')->visible(static fn (): bool => (bool) Auth::user()?->can('view_costs'))
                    ->state(static fn (Shipment $record): ?string => self::cost($record)),
                TextEntry::make('shipped_at')->label(__('admin.shipments.shipped_at'))->dateTime()->placeholder('—'),
                TextEntry::make('delivered_at')->label(__('order_ops.shipments.delivered_at'))->dateTime()->placeholder('—'),
                TextEntry::make('tracking_event_at')->label(__('order_ops.shipments.last_event_at'))->dateTime()->placeholder('—'),
            ]),
            Section::make(__('order_ops.shipments.contents'))->schema([
                RepeatableEntry::make('content_rows')->hiddenLabel()->contained(false)->columns(2)->maxItemsForProcessing(100)
                    ->state(static fn (Shipment $record): array => array_values(DB::table('shipment_items as s')->join('order_items as i', 'i.id', '=', 's.order_item_id')->where('s.shipment_id', $record->id)->orderBy('i.line_no')
                        ->get(['i.product_title_snapshot', 'i.width_mm', 'i.height_mm', 's.quantity'])
                        ->map(static fn (object $line): array => ['name' => $line->product_title_snapshot.($line->width_mm === null ? '' : ' · '.$line->width_mm.' × '.$line->height_mm.' mm'), 'quantity' => (int) $line->quantity])->all()))
                    ->schema([TextEntry::make('name')->label(__('admin.orders.product')), TextEntry::make('quantity')->label(__('admin.orders.quantity'))]),
            ]),
            Section::make(__('order_ops.shipments.history'))->schema([
                RepeatableEntry::make('history_rows')->hiddenLabel()->contained(false)->columns(3)->maxItemsForProcessing(100)->placeholder('—')
                    ->state(static fn (Shipment $record): array => self::history($record))
                    ->schema([TextEntry::make('at')->label(__('admin.stock.when')), TextEntry::make('status')->label(__('order_ops.shipments.history_status')), TextEntry::make('source')->label(__('order_ops.shipments.history_source'))]),
            ]),
            Section::make(__('order_ops.shipments.actions_taken'))->schema([
                RepeatableEntry::make('action_rows')->hiddenLabel()->contained(false)->columns(3)->maxItemsForProcessing(100)->placeholder('—')
                    ->state(static fn (Shipment $record): array => self::actions($record))
                    ->schema([TextEntry::make('at')->label(__('admin.stock.when')), TextEntry::make('what')->label(__('order_ops.timeline.event')), TextEntry::make('who')->label(__('order_ops.timeline.actor'))]),
            ]),
        ]);
    }

    /**
     * Volumetric weight in kilograms with two decimals: volume in cubic centimetres over the carrier's divisor, in whole numbers.
     */
    private static function volumetricWeight(Shipment $record): ?string
    {
        $divisor = (int) $record->getAttribute('volumetric_divisor');

        if ($divisor <= 0 || $record->getAttribute('length_mm') === null) {
            return null;
        }

        $hundredths = intdiv((int) $record->getAttribute('length_mm') * (int) $record->getAttribute('width_mm') * (int) $record->getAttribute('height_mm'), $divisor * 10);

        return sprintf('%d,%02d', intdiv($hundredths, 100), $hundredths % 100);
    }

    private static function cost(Shipment $record): ?string
    {
        $cost = $record->getAttribute('shipping_cost_minor');
        $currency = DB::table('orders')->where('id', $record->getAttribute('order_id'))->value('currency_code');

        return $cost === null || ! is_string($currency) ? null : PanelMoney::format((int) $cost, $currency);
    }

    /**
     * What the carrier, a poll and staff reported about the parcel, oldest first (Q-03).
     *
     * @return list<array{at: string, status: string, source: string}>
     */
    private static function history(Shipment $record): array
    {
        $clock = app(ShopClock::class);

        return array_map(static fn (object $event): array => [
            'at' => $clock->panelDateTime(CarbonImmutable::parse((string) $event->occurred_at, 'UTC')),
            'status' => $event->status_key === null ? (string) __('order_ops.shipments.history_unchanged') : (string) ShipmentStatus::from((string) $event->status_key)->getLabel(),
            'source' => __('order_ops.shipments.sources.'.$event->source).($event->actor_name === null ? '' : ' · '.$event->actor_name),
        ], app(ShipmentEventLog::class)->for($record->id));
    }

    /**
     * @return list<array{at: string, what: string, who: string}>
     */
    private static function actions(Shipment $record): array
    {
        $clock = app(ShopClock::class);

        return array_values(Activity::query()->where('subject_type', $record->getMorphClass())->where('subject_id', $record->id)->with('causer')->orderBy('id')->limit(100)->get()
            ->map(static fn (Activity $entry): array => [
                'at' => $entry->created_at === null ? '—' : $clock->panelDateTime($entry->created_at),
                'what' => trans()->has('order_ops.shipments.events.'.$entry->event) ? (string) __('order_ops.shipments.events.'.$entry->event) : (string) $entry->event,
                'who' => (string) ($entry->causer?->getAttribute('name') ?? __('order_ops.timeline.system')),
            ])->all());
    }
}
