<?php

declare(strict_types=1);

namespace App\Services\Returns;

use App\Contracts\OutboxHandler;
use App\Enums\ReturnStatus;
use App\Mail\ReturnStatusMail;
use App\Models\Order;
use App\Services\Messaging\MessageKey;
use App\Services\Notifications\MemberNews;
use App\Services\Notifications\OrderPush;
use App\Services\Notifications\OrderSms;
use App\Services\Notifications\TeamEventAlerts;
use App\Services\Outbox\HandledEvents;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Turns a `return.status_changed` message into the customer's e-mail (template `return_status`, IAD-21, IAD-23) and, for a new
 * request, the panel message of the staff who decide returns (BLD-53). Repeating an event sends nothing twice. A confirmed refund
 * has its own e-mail (RefundNotice), so it is not announced here.
 */
final readonly class ReturnStatusNotificationHandler implements OutboxHandler
{
    public function __construct(private TeamEventAlerts $teamAlerts, private ReturnHistory $history, private OrderSms $orderSms, private OrderPush $orderPush, private MemberNews $news, private HandledEvents $handled) {}

    public function handle(string $eventId, array $payload): void
    {
        $return = DB::table('returns')->where('public_id', (string) ($payload['return_public_id'] ?? ''))->first();
        $status = ReturnStatus::tryFrom((string) ($payload['to'] ?? ''));
        $order = $return === null ? null : Order::query()->find($return->order_id);

        if ($status === null || $return === null || ! $order instanceof Order) {
            return;
        }

        $marker = 'notified:return:'.$eventId;

        if (! $this->handled->claim($marker)) {
            return;
        }

        try {
            if ($status === ReturnStatus::Requested) {
                $this->teamAlerts->returnRequested($order->order_number, (string) $return->public_id);
            }

            $email = DB::table('order_contacts')->where('order_id', $order->id)->value('email');

            if ($status !== ReturnStatus::Refunded && ! $this->noParcelCameBack($status, (int) $return->id) && ReturnStatusMail::supports($status)) {
                // Optional and off by default (CK-028); has its own key per event, so a missing e-mail address does not stop it.
                $this->orderSms->send('return_status', $order, $status->value.'-'.$eventId, ['status' => (string) __('sms.return_states.'.$status->value, [], $order->locale)]);
                $this->orderPush->send('return_status', $order, $status->value.'-'.$eventId, ['status' => (string) __('sms.return_states.'.$status->value, [], $order->locale)]);
            }

            if ($status !== ReturnStatus::Refunded && ! $this->noParcelCameBack($status, (int) $return->id) && ReturnStatusMail::supports($status) && is_string($email) && $email !== '') {
                $mail = new ReturnStatusMail($order, $status, $this->history->customerNote((int) $return->id), $return->return_shipping_code, (string) $return->reason_code, (string) $return->requested_at, $this->pieces((int) $return->id), app(ReturnDestination::class));
                // The outbox event is the step: a repeat of the same event never mails twice.
                Mail::to($email)->send(MessageKey::tag($mail, MessageKey::of('return_status', 'return', (string) $return->public_id, $status->value.'-'.$eventId, 'mail')));
            }

            // The member's list also tells of the refund, whose e-mail is sent elsewhere.
            if ($status === ReturnStatus::Refunded || (ReturnStatusMail::supports($status) && ! $this->noParcelCameBack($status, (int) $return->id))) {
                $this->news->returnStatus($order->user_id, (string) $return->public_id, $eventId, $order->order_number, $status->value);
            }
        } catch (Throwable $exception) {
            // The relay retries a failed event; without this the retry would find the marker and nobody would be told.
            $this->handled->release($marker);

            throw $exception;
        }
    }

    /**
     * "Your parcel reached us" is untrue when staff resolved the request without a pick-up (TD-187).
     */
    private function noParcelCameBack(ReturnStatus $status, int $returnId): bool
    {
        return $status === ReturnStatus::Received && $this->history->resolvedWithoutPickup($returnId);
    }

    /**
     * @return list<string> what the request names, as the confirmation repeats it
     */
    private function pieces(int $returnId): array
    {
        return array_values(DB::table('return_items as r')->join('order_items as i', 'i.id', '=', 'r.order_item_id')->where('r.return_id', $returnId)->orderBy('i.line_no')
            ->get(['r.quantity', 'i.product_title_snapshot'])->map(static fn (object $row): string => $row->quantity.' × '.$row->product_title_snapshot)->all());
    }
}
