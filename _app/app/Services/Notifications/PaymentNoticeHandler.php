<?php

declare(strict_types=1);

namespace App\Services\Notifications;

use App\Contracts\OutboxHandler;
use App\Mail\BankTransferInstructionsMail;
use App\Mail\BankTransferRejectedMail;
use App\Mail\CashOnDeliveryReceivedMail;
use App\Mail\PaymentConfirmedMail;
use App\Mail\PaymentFailedMail;
use App\Mail\RefundMail;
use App\Models\Order;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\DB;

/**
 * Builds and sends the e-mail of one payment notice from the order's own rows. An order without an e-mail address, or a notice
 * whose record is gone, sends nothing.
 */
final readonly class PaymentNoticeHandler implements OutboxHandler
{
    public function __construct(private OrderMailDelivery $delivery, private OrderSms $orderSms, private OrderPush $orderPush) {}

    public function handle(string $eventId, array $payload): void
    {
        $order = Order::query()->where('public_id', (string) ($payload['order_public_id'] ?? ''))->first();

        if (! $order instanceof Order) {
            return;
        }

        $mail = $this->mail((string) ($payload['kind'] ?? ''), $order, $payload);

        if (($payload['kind'] ?? null) === PaymentNotices::PAYMENT_FAILED) {
            // Optional and off by default (CK-028); the event is the step, so a repeat queues nothing twice.
            $this->orderSms->send('payment_failed', $order, 'failed-'.$eventId, unlessCancelled: true);
            $this->orderPush->send('payment_failed', $order, 'failed-'.$eventId, unlessCancelled: true);
        }

        if ($mail instanceof Mailable) {
            $this->delivery->once($eventId, $order, $mail);
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function mail(string $kind, Order $order, array $payload): ?Mailable
    {
        return match ($kind) {
            PaymentNotices::TRANSFER_INSTRUCTIONS => $this->instructions($order),
            PaymentNotices::COD_RECEIVED => new CashOnDeliveryReceivedMail($order),
            PaymentNotices::PAYMENT_CONFIRMED => new PaymentConfirmedMail($order),
            PaymentNotices::PAYMENT_FAILED => new PaymentFailedMail($order),
            PaymentNotices::TRANSFER_REJECTED => new BankTransferRejectedMail($order, isset($payload['short_by_minor']) ? (int) $payload['short_by_minor'] : null),
            PaymentNotices::REFUNDED => isset($payload['amount_minor']) && (int) $payload['amount_minor'] > 0 ? new RefundMail($order, (int) $payload['amount_minor'], (string) ($payload['method'] ?? RefundMail::PROVIDER_METHOD)) : null,
            default => null,
        };
    }

    private function instructions(Order $order): ?Mailable
    {
        $payment = DB::table('bank_transfer_payments')->where('order_id', $order->id)->orderByDesc('id')->first(['bank_name_snapshot', 'account_holder_snapshot', 'iban_snapshot']);

        if ($payment === null) {
            return null;
        }

        // The SMS has its own persistent key, so a repeat of the event queues it once and a missing e-mail address does not stop it.
        $this->orderSms->send('bank_transfer_instructions', $order, 'opened', ['iban' => (string) $payment->iban_snapshot], unlessCancelled: true);
        $this->orderPush->send('bank_transfer_instructions', $order, 'opened', unlessCancelled: true);

        return new BankTransferInstructionsMail($order, ['bank_name' => (string) $payment->bank_name_snapshot, 'account_holder' => (string) $payment->account_holder_snapshot, 'iban' => (string) $payment->iban_snapshot]);
    }
}
