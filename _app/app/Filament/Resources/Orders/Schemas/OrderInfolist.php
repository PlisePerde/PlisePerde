<?php

declare(strict_types=1);

namespace App\Filament\Resources\Orders\Schemas;

use App\Enums\OrderStatus;
use App\Filament\Support\RecordMemo;
use App\Models\Order;
use App\Models\OrderCancellationRequest;
use App\Models\OrderItem;
use App\Services\Localization\MoneyFormatter;
use App\Services\Localization\ShopClock;
use App\Services\Orders\OrderLineChoices;
use App\Services\Orders\OrderTimeline;
use App\Services\Production\DeliveryRisk;
use App\Services\Production\PromisedDateRevision;
use App\Services\Returns\RefundDeadlines;
use Carbon\CarbonImmutable;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

/**
 * Order detail layout. Entries the viewer may not see are not rendered at all (docs: hidden/visible run on the server).
 */
final class OrderInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            // The buyer's own note stands first, so a wish about the order is read before anything is done with it. It is free text and
            // may carry personal data.
            Section::make(__('order_note.customer'))->icon(Heroicon::OutlinedChatBubbleLeftEllipsis)->iconColor('warning')
                ->visible(static fn (Order $record): bool => filled($record->customer_note) && self::can('view_personal_data'))
                ->schema([TextEntry::make('customer_note')->hiddenLabel()->columnSpanFull()]),
            Section::make(__('order_note.summary'))->columns(3)->schema([
                TextEntry::make('order_number')->label(__('admin.orders.number')),
                TextEntry::make('status')->label(__('admin.orders.status'))->badge(),
                TextEntry::make('promised_delivery_date')->label(__('order_infolist.promised'))->date()->placeholder('—'),
                TextEntry::make('late_delivery_accepted_at')->label(__('consumer_rights_admin.late_accepted_at'))->dateTime()
                    ->visible(static fn (Order $record): bool => $record->late_delivery_accepted_at !== null),
                TextEntry::make('service_early_start_accepted_at')->label(__('consumer_rights_admin.early_start_accepted_at'))->dateTime()->helperText(static fn (Order $record): ?string => $record->service_early_start_consent_text)
                    ->visible(static fn (Order $record): bool => $record->service_early_start_accepted_at !== null),
                TextEntry::make('performance_refund_due')->label(__('consumer_rights_admin.performance_refund_due'))->date()->color('danger')
                    ->state(static fn (Order $record): ?string => $record->cannot_fulfil_notified_at === null ? null : app(RefundDeadlines::class)->performanceDeadlineOf(CarbonImmutable::instance($record->cannot_fulfil_notified_at))->toDateString())
                    ->visible(static fn (Order $record): bool => $record->cannot_fulfil_notified_at !== null),
                TextEntry::make('import_charges_payer')->label(__('consumer_rights_admin.import_charges'))
                    ->formatStateUsing(static fn (string $state): string => (string) __('settings_choices.legal_import_charges_payer.'.$state))
                    ->visible(static fn (Order $record): bool => $record->import_charges_payer !== null),
                TextEntry::make('total_minor')->label(__('admin.orders.total'))
                    ->state(static fn (Order $record): string => self::money($record, $record->total_minor))
                    ->visible(static fn (): bool => self::can('view_prices')),
                OrderPaymentsSection::method(),
                OrderPaymentsSection::transferNotice(),
                TextEntry::make('payment_due_at')->label(__('order_payments.due'))->dateTime()->visible(static fn (Order $record): bool => $record->getAttribute('payment_due_at') !== null && $record->status === OrderStatus::PendingPayment),
                ...OrderFulfilmentInfolist::stateEntries(),
            ]),
            Section::make(__('admin.orders.product'))->schema([
                RepeatableEntry::make('items')->hiddenLabel()->contained(false)->columns(4)->schema([
                    TextEntry::make('product_title_snapshot')->label(__('admin.orders.product')),
                    TextEntry::make('size')->label(__('admin.orders.size'))
                        ->state(static fn (OrderItem $record): string => $record->width_mm === null ? '—' : $record->width_mm.' × '.$record->height_mm.' mm'),
                    TextEntry::make('quantity')->label(__('admin.orders.quantity')),
                    TextEntry::make('room_label')->label(__('order_ops.line.room'))->visible(static fn (OrderItem $record): bool => filled($record->room_label)),
                    TextEntry::make('choices')->label(__('order_infolist.choices'))->columnSpanFull()->placeholder('—')
                        ->state(static fn (OrderItem $record): ?string => app(OrderLineChoices::class)->describe($record) ?: null),
                    TextEntry::make('unit_price_snapshot_minor')->label(__('order_ops.totals.unit_price_net'))
                        ->state(static fn (OrderItem $record): string => self::money($record->order ?? Order::query()->findOrFail($record->order_id), (int) $record->getAttribute('unit_price_snapshot_minor')))
                        ->visible(static fn (): bool => self::can('view_prices')),
                    TextEntry::make('line_discount')->label(__('order_ops.totals.discount'))
                        ->state(static fn (OrderItem $record): string => self::money($record->order ?? Order::query()->findOrFail($record->order_id), -(int) $record->getAttribute('discount_minor')))
                        ->visible(static fn (OrderItem $record): bool => self::can('view_prices') && (int) $record->getAttribute('discount_minor') !== 0),
                    TextEntry::make('total_minor')->label(__('admin.orders.line_total'))
                        ->state(static fn (OrderItem $record): string => self::money($record->order ?? Order::query()->findOrFail($record->order_id), $record->total_minor))
                        ->visible(static fn (): bool => self::can('view_prices')),
                ]),
            ]),
            OrderTotalsSection::make(),
            OrderWarrantySection::make(),
            // The promised day, the day today's plan points to and every change of the promise (URT-27, URT-29).
            Section::make(__('admin_operations.order.delivery_plan'))->columns(['default' => 1, 'md' => 2])->visible(static fn (Order $record): bool => $record->getAttribute('promised_delivery_date') !== null)->schema([
                TextEntry::make('promised_delivery_date')->label(__('admin_operations.order.promised'))->date(),
                TextEntry::make('expected_delivery')->label(__('admin_operations.order.expected'))->date()->placeholder('—')
                    ->state(static fn (Order $record): ?string => app(DeliveryRisk::class)->expectedLatest($record)?->toDateString())
                    ->color(static fn (Order $record): ?string => app(DeliveryRisk::class)->isLate($record) ? 'danger' : null),
                TextEntry::make('delivery_date_changes')->label(__('admin_operations.order.date_history'))->listWithLineBreaks()->placeholder('—')->columnSpanFull()
                    ->state(static fn (Order $record): array => array_map(self::dateChange(...), app(PromisedDateRevision::class)->history($record->id))),
            ]),
            OrderCustomerSection::make(),
            Section::make(__('admin.orders.cancellation_request'))->visible(static fn (Order $record): bool => self::cancellationRequest($record) instanceof OrderCancellationRequest)->schema([
                TextEntry::make('cancellation_request')->hiddenLabel()
                    ->state(static function (Order $record): string {
                        $request = self::cancellationRequest($record);

                        return $request instanceof OrderCancellationRequest ? ($request->created_at === null ? '' : app(ShopClock::class)->panelDateTime($request->created_at)).' · '.__('admin.orders.cancellation_channels.'.$request->channel).($request->reason === null ? '' : ' · '.$request->reason) : '';
                    }),
                TextEntry::make('cancellation_decision')->label(__('order_ops.infolist.decision'))
                    ->state(static fn (Order $record): string => OrderFulfilmentInfolist::decision($record, self::cancellationRequest($record))),
            ]),
            ...OrderFulfilmentInfolist::sections(),
            ...OrderPaymentsSection::sections(),
            Section::make(__('admin.orders.history'))->schema([
                RepeatableEntry::make('timeline_rows')->hiddenLabel()->contained(false)->columns(5)->maxItemsForProcessing(500)
                    ->placeholder(__('order_note.no_history'))
                    ->state(static fn (Order $record): array => app(OrderTimeline::class)->of($record, self::can('view_prices')))
                    ->schema([
                        TextEntry::make('at')->label(__('order_infolist.when')),
                        TextEntry::make('kind')->label(__('order_ops.timeline.kind'))->badge()->color('gray'),
                        TextEntry::make('text')->label(__('order_ops.timeline.event')),
                        TextEntry::make('actor')->label(__('order_ops.timeline.actor')),
                        TextEntry::make('note')->label(__('admin.orders.note'))->placeholder('—'),
                    ]),
            ]),
        ]);
    }

    private static function can(string $permission): bool
    {
        return (bool) Auth::user()?->can($permission);
    }

    private static function money(Order $order, int $minor): string
    {
        return app(MoneyFormatter::class)->formatMinor($minor, $order->currency_code, app()->getLocale());
    }

    private static function cancellationRequest(Order $order): ?OrderCancellationRequest
    {
        return app(RecordMemo::class)->remember($order, 'cancellationRequest', static fn (): ?OrderCancellationRequest => OrderCancellationRequest::query()->where('order_id', $order->id)->first());
    }

    /**
     * @param  array{previous: string|null, new: string, reason: string, notified: bool, at: string}  $change
     */
    private static function dateChange(array $change): string
    {
        $day = static fn (?string $date): string => $date === null ? '—' : CarbonImmutable::parse($date)->format(config()->string('regional.date_format'));

        return $day($change['previous']).' → '.$day($change['new']).' · '.$change['reason'].($change['notified'] ? ' · '.__('admin_operations.order.notified') : '');
    }
}
