<?php

declare(strict_types=1);

namespace App\Services\Orders;

use App\Enums\CustomerNotice;
use App\Enums\OrderStatus;
use App\Exceptions\Orders\DeliveryNoticeException;
use App\Mail\LegalNoticeMail;
use App\Models\Order;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Messaging\MessageKey;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Tells the customer in writing that the order cannot be performed at all (the contract's duty to inform within
 * `legal.periods.stockout_notice_days`). Cancelling and refunding stay the normal staff actions; this records and sends the
 * notice. A delay is told by the one action that moves the promised day (PromisedDateRevision, MSF-28).
 */
final readonly class DeliveryNotices
{
    public function __construct(private AuditLogger $audit, private OrderLinks $links) {}

    public static function mayNotify(Order $order): bool
    {
        return ! in_array($order->status, [OrderStatus::Delivered, OrderStatus::Completed, OrderStatus::Cancelled, OrderStatus::PendingPayment], true);
    }

    /**
     * @throws DeliveryNoticeException for an order no longer open or without an e-mail address
     */
    public function cannotBePerformed(Order $order, string $reason, User $actor): void
    {
        if (! self::mayNotify($order)) {
            throw DeliveryNoticeException::orderNotOpen();
        }

        $email = DB::table('order_contacts')->where('order_id', $order->id)->value('email');

        if (! is_string($email) || $email === '') {
            throw DeliveryNoticeException::noAddress();
        }

        $replace = ['reason' => rtrim(trim($reason), '.').'.', 'days' => (string) config()->integer('legal.periods.stockout_refund_days')];

        // The refund period runs from the first notice (contract 6.6); a repeated or reworded notice never restarts it.
        DB::table('orders')->where('id', $order->id)->whereNull('cannot_fulfil_notified_at')->update(['cannot_fulfil_notified_at' => now(), 'updated_at' => now()]);
        $this->audit->record('orders', 'cannot_fulfil', 'Customer told about the delivery', ['order' => $order->public_id] + $replace, $order, $actor);
        $mail = new LegalNoticeMail(CustomerNotice::CannotFulfil, $order->locale, ['number' => $order->order_number] + $replace, $this->links->signed($order));
        // One notice per order and reason: a repeated confirmation never mails the same words twice (BLD-46).
        Mail::to($email)->queue(MessageKey::tag($mail, MessageKey::of('legal_notice', 'order', $order->public_id, 'cannot_fulfil-'.substr(hash('sha256', $replace['reason']), 0, 16), 'mail')));
    }
}
