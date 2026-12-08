<?php

declare(strict_types=1);

namespace App\Services\Orders;

use App\Enums\OrderStatus;
use App\Mail\PaymentLinkMail;
use App\Models\Order;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Messaging\MessageKey;
use App\Services\Notifications\OrderSms;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use stdClass;

/**
 * The signed card payment address of an order that waits for its payment, for staff who took the order by phone.
 */
final readonly class CardPaymentLink
{
    public function __construct(private OrderLinks $links, private AuditLogger $audit, private OrderSms $sms) {}

    public static function isOffered(Order $order): bool
    {
        return $order->status === OrderStatus::PendingPayment && $order->payment_method->isCard();
    }

    public function url(Order $order): string
    {
        return $this->links->signedPage($order, 'card.payment');
    }

    public function emailOf(Order $order): ?string
    {
        $email = $this->contact($order)?->email;

        return is_string($email) && $email !== '' ? $email : null;
    }

    /**
     * @return bool false when the order has no e-mail address
     */
    public function send(Order $order, User $actor): bool
    {
        $contact = $this->contact($order);
        $email = $this->emailOf($order);

        if ($email === null || ! $contact instanceof stdClass) {
            return false;
        }

        $mail = new PaymentLinkMail($order->locale, trim($contact->first_name.' '.$contact->last_name), ['number' => $order->order_number], $this->url($order));
        // Staff may send it again later; a double click within the same second is still one message.
        Mail::to($email)->send(MessageKey::tag($mail, MessageKey::of('payment_link', 'order', $order->public_id, (string) now()->getTimestamp(), 'mail')));
        // The address itself opens the order, so it is never written to the log.
        $this->audit->record('order', 'payment_link_sent', 'Card payment link sent', ['order' => $order->public_id], $order, $actor);

        return true;
    }

    public function phoneOf(Order $order): ?string
    {
        $phone = DB::table('order_contacts')->where('order_id', $order->id)->value('phone');

        return is_string($phone) && $phone !== '' ? $phone : null;
    }

    /**
     * @return bool false when the order has no phone number
     */
    public function sendSms(Order $order, User $actor): bool
    {
        if ($this->phoneOf($order) === null) {
            return false;
        }

        // The order messages' own path: the phone of the order, the quiet hours of the recipient and the send log.
        $this->sms->send('payment_link', $order, (string) now()->getTimestamp(), ['link' => $this->url($order)]);
        $this->audit->record('order', 'payment_link_sms_sent', 'Card payment link sent by SMS', ['order' => $order->public_id], $order, $actor);

        return true;
    }

    private function contact(Order $order): ?stdClass
    {
        return DB::table('order_contacts')->where('order_id', $order->id)->first(['email', 'first_name', 'last_name']);
    }
}
