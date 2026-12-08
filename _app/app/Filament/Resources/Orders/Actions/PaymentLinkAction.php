<?php

declare(strict_types=1);

namespace App\Filament\Resources\Orders\Actions;

use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Services\Orders\CardPaymentLink;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;

/**
 * Shows the card payment link of a waiting order again and can e-mail it (docs/06-panels/blueprints/admin-order.md, G-03).
 */
final class PaymentLinkAction
{
    public static function make(ViewOrder $page): Action
    {
        return Action::make('paymentLink')
            ->label(__('order_ops.payment_link.action'))
            ->visible(static fn (): bool => self::mayUse($page))
            ->modalSubmitActionLabel(__('order_ops.payment_link.submit'))
            ->schema([
                TextEntry::make('link')->label(__('order_ops.payment_link.link'))->helperText(__('order_ops.payment_link.help'))->copyable()
                    ->state(static fn (): ?string => self::mayUse($page) ? app(CardPaymentLink::class)->url($page->orderModel()) : null),
                Checkbox::make('send_email')->label(__('order_ops.payment_link.send_email'))
                    ->visible(static fn (): bool => app(CardPaymentLink::class)->emailOf($page->orderModel()) !== null),
                Checkbox::make('send_sms')->label(__('order_ops.payment_link.send_sms'))
                    ->visible(static fn (): bool => app(CardPaymentLink::class)->phoneOf($page->orderModel()) !== null),
            ])
            ->action(static function (array $data) use ($page): void {
                $actor = OrderPageAction::authorize($page, self::mayUse($page));

                if (($data['send_sms'] ?? false) === true) {
                    $queued = app(CardPaymentLink::class)->sendSms($page->orderModel(), $actor);
                    $notice = Notification::make()->title(__($queued ? 'order_ops.payment_link.sms_queued' : 'order_ops.payment_link.no_phone'));
                    ($queued ? $notice->success() : $notice->warning())->send();
                }

                if (($data['send_email'] ?? false) !== true) {
                    return;
                }

                $sent = app(CardPaymentLink::class)->send($page->orderModel(), $actor);
                $notification = Notification::make()->title(__($sent ? 'order_ops.payment_link.sent' : 'order_ops.payment_link.no_email'));
                ($sent ? $notification->success() : $notification->warning())->send();
            });
    }

    private static function mayUse(ViewOrder $page): bool
    {
        return OrderPageAction::allows('change_order_status')
            && (bool) OrderPageAction::actor()?->can('view', $page->orderModel())
            && CardPaymentLink::isOffered($page->orderModel());
    }
}
