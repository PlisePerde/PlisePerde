<?php

declare(strict_types=1);

namespace App\Services\Notifications;

use App\Contracts\CustomerInbox;
use App\Contracts\CustomerLinks;
use App\Contracts\OutboxHandler;
use App\Data\Notifications\CustomerNotice;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Mail\BankTransferExpiredMail;
use App\Mail\OrderPackedMail;
use App\Mail\OrderStatusMail;
use App\Models\Order;
use App\Models\User;
use App\Services\Messaging\Templates\TemplateStates;
use App\Services\Orders\OrderStatusTransitionService;
use App\Services\Routing\CustomerPanelPaths;
use App\Services\Warranty\WarrantyCertificate;
use Illuminate\Support\Facades\DB;

/**
 * Turns an `order.status_changed` outbox message into what the people concerned hear: the customer's e-mail, once per event
 * (OrderMailDelivery), the SMS of the states that have one, the member's panel notification and the team's notice of a new order.
 */
final readonly class OrderStatusNotificationHandler implements OutboxHandler
{
    /** Order states that also send an SMS, with the template of each (notifications.md §2). */
    private const array SMS = ['placed' => 'order_received', 'shipped' => 'order_shipped', 'cancelled' => 'order_cancelled', 'in_production' => 'order_in_production'];

    public function __construct(
        private OrderMailDelivery $delivery,
        private WarrantyCertificate $warranty,
        private CustomerInbox $inbox,
        private CustomerLinks $links,
        private OrderSms $orderSms,
        private OrderPush $orderPush,
        private TeamEventAlerts $teamAlerts,
        private TemplateStates $states,
    ) {}

    public function handle(string $eventId, array $payload): void
    {
        $status = OrderStatus::tryFrom((string) ($payload['to'] ?? ''));
        $order = Order::query()->where('public_id', (string) ($payload['order_public_id'] ?? ''))->first();

        if ($status === OrderStatus::Packed && $order instanceof Order) {
            // An optional notice, off until a manager turns the template on (CK-028).
            if ($this->states->isEnabled('order_packed')) {
                $this->delivery->once($eventId, $order, new OrderPackedMail($order), null, $status->value);
            }

            return;
        }

        if ($status === OrderStatus::PendingPayment && $order instanceof Order && in_array($order->payment_method, [PaymentMethod::BankTransfer, PaymentMethod::CashOnDelivery], true)
            && cache()->add('team-new-order-waiting:'.$order->id, true, now()->addDays(config()->integer('notification_limits.event_marker_days')))) {
            $this->teamAlerts->orderAwaitingStaff($order);
        }

        if ($status === null || ! OrderStatusMail::supports($status) || ! $order instanceof Order) {
            return;
        }

        if ($status === OrderStatus::Delivered) {
            // Delivery starts the warranty (IAD-62): the register and the certificate are made now, even without an e-mail address (IAD-65).
            $this->warranty->stored($order);
        }

        $expired = $status === OrderStatus::Cancelled && $this->expiredBankTransfer($order);

        if ($status === OrderStatus::Placed && cache()->add('team-new-order:'.$order->id, true, now()->addDays(config()->integer('notification_limits.event_marker_days')))) {
            $this->teamAlerts->orderPlaced($order);
        }

        // The SMS has its own persistent key, so a repeat of the event queues nothing twice and a missing e-mail address does not stop it.
        $this->sms($order, $status, $expired);

        $this->delivery->once($eventId, $order, $expired ? new BankTransferExpiredMail($order) : new OrderStatusMail($order, $status), fn () => $this->tellMember($order, $status), $status->value);
    }

    /**
     * A member also finds the news in the account's notification list (customer-panel.md §1).
     */
    private function tellMember(Order $order, OrderStatus $status): void
    {
        $member = $order->user_id === null ? null : User::query()->find($order->user_id);

        if (! $member instanceof User) {
            return;
        }

        $paths = app(CustomerPanelPaths::class);
        $language = $paths->memberLocale($member->preferred_locale);

        $this->inbox->deliver($member, new CustomerNotice(
            (string) __('order_lines.status_notice', ['number' => $order->order_number, 'status' => __('order_statuses.'.$status->value, [], $language)], $language),
            $this->links->orders($language),
            (string) __('customer.orders.view', [], $language),
        ));
    }

    private function sms(Order $order, OrderStatus $status, bool $expired): void
    {
        $template = $expired ? 'bank_transfer_expired' : (self::SMS[$status->value] ?? null);

        if ($template !== null) {
            $this->orderSms->send($template, $order, $status->value, unlessCancelled: $status !== OrderStatus::Cancelled);
            $this->orderPush->send($template, $order, $status->value, unlessCancelled: $status !== OrderStatus::Cancelled);
        }
    }

    /**
     * A bank transfer that never arrived: the member is told why the order was closed (OTM-54).
     */
    private function expiredBankTransfer(Order $order): bool
    {
        return DB::table('order_status_history')->where('order_id', $order->id)->where('to_status', OrderStatus::Cancelled->value)->where('reason_code', OrderStatusTransitionService::REASON_PAYMENT_EXPIRED)->exists()
            && DB::table('bank_transfer_payments')->where('order_id', $order->id)->exists();
    }
}
