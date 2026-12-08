<?php

declare(strict_types=1);

namespace App\Filament\Resources\Orders\Actions;

use App\Exceptions\Payments\PaymentNotAllowedException;
use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Filament\Schemas\MinorUnitInput;
use App\Models\Order;
use App\Services\Localization\MoneyFormatter;
use App\Services\Localization\ShopClock;
use App\Services\Payments\BankTransferBalance;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;

/**
 * "Remaining amount received": staff record a further bank transfer against the balance of an order approved as a deposit (TD-008).
 * It needs the permission that approves bank transfers, never takes more than is owed and is audited by the service.
 */
final class CollectBalanceAction
{
    private const string PERMISSION = 'approve_bank_transfer';

    public static function make(ViewOrder $page): Action
    {
        $due = static fn (Order $order): int => app(BankTransferBalance::class)->due($order->id);

        return Action::make('collectBalance')
            ->label(__('order_ops.actions.collect_balance'))
            ->visible(static fn (): bool => OrderPageAction::allows(self::PERMISSION) && $due($page->orderModel()) > 0)
            ->modalDescription(static fn (): string => (string) __('order_ops.actions.collect_balance_help', ['amount' => app(MoneyFormatter::class)->formatMinor($due($page->orderModel()), $page->orderModel()->currency_code, app()->getLocale())]))
            ->fillForm(static fn (): array => ['amount' => $due($page->orderModel()), 'received_on' => app(ShopClock::class)->today()])
            ->schema([
                MinorUnitInput::make('amount')->label(__('order_ops.actions.balance_amount'))->required(),
                DatePicker::make('received_on')->label(__('payments_admin.bank.received_on'))->required()->maxDate(static fn (): string => app(ShopClock::class)->today()),
                Textarea::make('note')->label(__('admin.orders.note'))->required()->maxLength(500),
            ])
            ->action(static function (array $data) use ($page, $due): void {
                $actor = OrderPageAction::authorize($page, OrderPageAction::allows(self::PERMISSION) && $due($page->orderModel()) > 0);

                try {
                    app(BankTransferBalance::class)->collect($page->orderModel()->id, (int) $data['amount'], substr((string) $data['received_on'], 0, 10), (string) $data['note'], $actor);
                } catch (PaymentNotAllowedException $exception) {
                    report($exception);
                    Notification::make()->title((string) __('order_ops.actions.balance_refused'))->danger()->send();

                    return;
                }

                $page->forgetOrder();
                Notification::make()->title((string) __('order_ops.actions.balance_collected'))->success()->send();
            });
    }
}
