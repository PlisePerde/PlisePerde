<?php

declare(strict_types=1);

namespace App\Filament\Resources\Orders\Schemas;

use App\Enums\PaymentMethod;
use App\Filament\Resources\BankTransfers\BankTransferResource;
use App\Filament\Resources\CashOnDelivery\CashOnDeliveryResource;
use App\Filament\Resources\Orders\OrderRelatedRecords;
use App\Models\Order;
use App\Services\Cache\RequestMemo;
use App\Services\Orders\OrderPaymentHistory;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * How the order is paid and what hangs on it: every payment attempt (only with `view_prices`) and the related records.
 */
final class OrderPaymentsSection
{
    /**
     * @return list<Section>
     */
    public static function sections(): array
    {
        return [self::payments(), self::related()];
    }

    public static function method(): TextEntry
    {
        return TextEntry::make('payment_method')->label(__('order_payments.method'))->placeholder('—')
            ->formatStateUsing(static fn (mixed $state): string => (string) __('order_payments.methods.'.($state instanceof PaymentMethod ? $state->value : $state)))
            ->url(static fn (Order $record): ?string => self::methodScreen($record));
    }

    /**
     * Where the customer's bank transfer stands ("I made the payment", receipt, refusal), with the way to the screen that decides it (TD-028).
     */
    public static function transferNotice(): TextEntry
    {
        return TextEntry::make('transfer_notice')->label(__('order_payments.transfer_notice'))->badge()
            ->state(static fn (Order $record): ?string => self::transferStatus($record))
            ->formatStateUsing(static fn (?string $state): string => (string) __('admin.bank_transfer.statuses.'.$state))
            ->visible(static fn (Order $record): bool => self::transferStatus($record) !== null && BankTransferResource::canViewAny())
            ->url(static fn (Order $record): string => BankTransferResource::getUrl('index', ['search' => $record->order_number]));
    }

    private static function transferStatus(Order $order): ?string
    {
        // One read per request: the state, the visibility and the link all ask for it.
        return app(RequestMemo::class)->remember('order-page:transfer-status:'.$order->id, static function () use ($order): ?string {
            $status = DB::table('bank_transfer_payments')->where('order_id', $order->id)->orderByDesc('id')->value('status');

            return is_string($status) ? $status : null;
        });
    }

    private static function methodScreen(Order $order): ?string
    {
        $method = $order->getAttribute('payment_method');
        $method = $method instanceof PaymentMethod ? $method : PaymentMethod::tryFrom((string) $method);
        /** @var class-string<resource>|null $screen */
        $screen = match ($method) {
            PaymentMethod::BankTransfer => BankTransferResource::class,
            PaymentMethod::CashOnDelivery => CashOnDeliveryResource::class,
            default => null,
        };

        return $screen !== null && $screen::canViewAny() ? $screen::getUrl('index', ['search' => $order->order_number]) : null;
    }

    private static function payments(): Section
    {
        return Section::make(__('order_payments.title'))->visible(static fn (): bool => (bool) Auth::user()?->can('view_prices'))->schema([
            RepeatableEntry::make('payment_rows')->hiddenLabel()->contained(false)->columns(4)->maxItemsForProcessing(50)
                ->placeholder(__('order_payments.none'))
                ->state(static fn (Order $record): array => app(OrderPaymentHistory::class)->of($record))
                ->schema([
                    TextEntry::make('at')->label(__('order_infolist.when')),
                    TextEntry::make('provider')->label(__('order_ops.findings.provider')),
                    TextEntry::make('amount')->label(__('admin.orders.total')),
                    TextEntry::make('status')->label(__('admin_common.status'))->badge(),
                ]),
        ]);
    }

    private static function related(): Section
    {
        return Section::make(__('order_payments.related.title'))->schema([
            RepeatableEntry::make('related_rows')->hiddenLabel()->contained(false)->columns(3)->maxItemsForProcessing(200)
                ->placeholder(__('order_payments.related.none'))
                ->state(static fn (Order $record): array => OrderRelatedRecords::of($record))
                ->schema([
                    TextEntry::make('kind')->label(__('order_payments.related.kind')),
                    TextEntry::make('number')->label(__('order_payments.related.number'))
                        ->url(static function (TextEntry $component): ?string {
                            $row = $component->getContainer()->getConstantState();

                            return is_array($row) && is_string($row['url'] ?? null) ? $row['url'] : null;
                        }),
                    TextEntry::make('status')->label(__('admin_common.status'))->badge(),
                ]),
        ]);
    }
}
