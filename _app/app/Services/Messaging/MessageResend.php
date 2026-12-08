<?php

declare(strict_types=1);

namespace App\Services\Messaging;

use App\Models\MessageLog;
use App\Models\Order;
use App\Services\Messaging\Mail\MailDispatcher;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\DB;

/**
 * "Send again" on a row of the send log (CK-028). Only the order notices a customer may ask for again are rebuildable from the
 * order alone; the mail goes through the usual gate (closed channel, dead address, template switch) under a new key, so a
 * consent withdrawn or an address bounced since the first send still stops it.
 */
final readonly class MessageResend
{
    /** Order notices that are rebuilt from the order alone. */
    private const array TEMPLATES = ['payment_confirmed', 'bank_transfer_expired', 'cash_on_delivery'];

    public function __construct(private NotificationTemplates $templates, private MailDispatcher $dispatcher) {}

    public function canResend(MessageLog $log): bool
    {
        return $log->channel === 'email' && in_array($log->template_key, self::TEMPLATES, true) && $log->getAttribute('order_id') !== null;
    }

    /**
     * @return bool true when the message left; false when the gate held it back or it cannot be rebuilt
     */
    public function resend(MessageLog $log): bool
    {
        $order = $this->canResend($log) ? Order::query()->where('id', (int) $log->getAttribute('order_id'))->first() : null;
        $address = $order === null ? null : DB::table('order_contacts')->where('order_id', $order->id)->value('email');

        if (! $order instanceof Order || ! is_string($address) || $address === '') {
            return false;
        }

        $mail = $this->templates->withOrder($order, fn (): Mailable => $this->templates->make($log->template_key, $log->locale));
        MessageKey::tag($mail, MessageKey::of($log->template_key, 'order', $order->public_id, 'resend-'.$log->id.'-'.now()->timestamp, 'email'));

        return $this->dispatcher->send($address, $mail);
    }
}
