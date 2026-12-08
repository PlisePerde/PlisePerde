<?php

declare(strict_types=1);

namespace App\Filament\Resources\Orders\Schemas;

use App\Enums\OrderPaymentState;
use App\Models\Order;
use App\Models\OrderCancellationRequest;
use App\Services\Localization\MoneyFormatter;
use App\Services\Orders\DerivedOrderStatusResolver;
use App\Services\Orders\OrderPaymentStateResolver;
use App\Services\Payments\BankTransferBalance;
use App\Services\Payments\CancellationRefunds;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * The derived states, packages and refunds of the order page (admin-order.md §4.3). Money is only
 * rendered for viewers with `view_prices`; the IBAN only by its last four digits.
 */
final class OrderFulfilmentInfolist
{
    /**
     * @return list<TextEntry>
     */
    public static function stateEntries(): array
    {
        return [
            TextEntry::make('derived_status')->label(__('order_ops.infolist.derived_status'))->badge()->color('warning')
                ->state(static fn (Order $record): ?string => app(DerivedOrderStatusResolver::class)->for($record)?->label('tr'))
                ->visible(static fn (Order $record): bool => app(DerivedOrderStatusResolver::class)->for($record) !== null),
            TextEntry::make('payment_state')->label(__('order_ops.infolist.payment_state'))
                ->state(static function (Order $record): string {
                    $state = app(OrderPaymentStateResolver::class)->for($record);

                    // A free order (a sample) never waits for money.
                    return $record->total_minor === 0 && $state === OrderPaymentState::Awaiting ? (string) __('order_ops.infolist.payment_not_due') : $state->label('tr');
                })
                ->visible(static fn (): bool => self::can('view_prices')),
            TextEntry::make('balance_due')->label(__('order_ops.infolist.balance_due'))
                ->state(static fn (Order $record): string => self::money($record, app(BankTransferBalance::class)->due($record->id)))
                ->visible(static fn (Order $record): bool => self::can('view_prices') && app(BankTransferBalance::class)->due($record->id) > 0),
        ];
    }

    /**
     * @return list<Section>
     */
    public static function sections(): array
    {
        return [self::packages(), self::refunds()];
    }

    /**
     * The customer's request together with what was decided about it (SPR-19).
     */
    public static function decision(Order $order, ?OrderCancellationRequest $request): string
    {
        if (! $request instanceof OrderCancellationRequest) {
            return '';
        }

        $decision = (string) __('order_ops.infolist.decisions.'.($request->decision ?? 'waiting'));

        return $request->decision_note === null ? $decision : $decision.' · '.$request->decision_note;
    }

    private static function packages(): Section
    {
        return Section::make(__('order_ops.infolist.packages'))
            ->visible(static fn (Order $record): bool => DB::table('order_packages')->where('order_id', $record->id)->exists())
            ->schema([
                TextEntry::make('package_rows')->hiddenLabel()->listWithLineBreaks()
                    ->state(static fn (Order $record): array => DB::table('order_packages')->where('order_id', $record->id)->orderBy('package_no')->get()
                        ->map(static fn (stdClass $package): string => $package->package_no.'. '.__('order_ops.infolist.package', ['length' => $package->length_mm, 'width' => $package->width_mm, 'height' => $package->height_mm, 'weight' => $package->weight_g]))->all()),
            ]);
    }

    private static function refunds(): Section
    {
        return Section::make(__('order_ops.infolist.refunds'))
            ->visible(static fn (Order $record): bool => self::can('view_prices') && (self::refundRows($record) !== [] || app(CancellationRefunds::class)->pending($record->id)->isNotEmpty()))
            ->schema([
                TextEntry::make('pending_intents')->label(__('order_ops.infolist.pending_intents'))->listWithLineBreaks()
                    ->state(static fn (Order $record): array => app(CancellationRefunds::class)->pending($record->id)
                        ->map(static fn (stdClass $intent): string => self::money($record, (int) $intent->amount_minor).' · '.__('order_ops.providers.'.$intent->provider))->all())
                    ->visible(static fn (Order $record): bool => app(CancellationRefunds::class)->pending($record->id)->isNotEmpty()),
                RepeatableEntry::make('refund_rows')->hiddenLabel()->contained(false)->columns(4)->maxItemsForProcessing(200)
                    ->state(static fn (Order $record): array => self::refundRows($record))
                    ->schema([
                        TextEntry::make('amount')->label(__('order_ops.infolist.refund_amount')),
                        TextEntry::make('method')->label(__('order_ops.infolist.refund_method')),
                        TextEntry::make('status')->label(__('order_ops.infolist.refund_status')),
                        TextEntry::make('iban')->label(__('order_ops.infolist.refund_iban'))->placeholder('—'),
                    ]),
            ]);
    }

    /**
     * @return list<array{amount: string, method: string, status: string, iban: string|null}>
     */
    private static function refundRows(Order $order): array
    {
        return array_values(DB::table('refunds as r')->join('payment_operations as o', 'o.id', '=', 'r.refund_operation_id')
            ->where('r.order_id', $order->id)->orderBy('r.id')->get(['r.amount_minor', 'r.method', 'r.payee_iban_last4', 'o.status'])
            ->map(static fn (stdClass $refund): array => [
                'amount' => self::money($order, (int) $refund->amount_minor),
                'method' => (string) __('order_ops.infolist.methods.'.$refund->method),
                'status' => (string) __('order_ops.actions.refund_statuses.'.$refund->status),
                'iban' => $refund->payee_iban_last4 === null ? null : '•••• '.$refund->payee_iban_last4,
            ])->all());
    }

    private static function money(Order $order, int $minor): string
    {
        return app(MoneyFormatter::class)->formatMinor($minor, $order->currency_code, app()->getLocale());
    }

    private static function can(string $permission): bool
    {
        return (bool) Auth::user()?->can($permission);
    }
}
