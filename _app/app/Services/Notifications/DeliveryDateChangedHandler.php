<?php

declare(strict_types=1);

namespace App\Services\Notifications;

use App\Contracts\OutboxHandler;
use App\Mail\DeliveryDateChangedMail;
use App\Models\Order;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Sends the approved "your delivery date changed" message (SPR-32).
 */
final readonly class DeliveryDateChangedHandler implements OutboxHandler
{
    public function __construct(private OrderMailDelivery $delivery, private OrderSms $orderSms, private OrderPush $orderPush) {}

    public function handle(string $eventId, array $payload): void
    {
        $order = Order::query()->where('public_id', (string) ($payload['order_public_id'] ?? ''))->first();
        $change = $order instanceof Order ? DB::table('order_delivery_date_changes')->where('order_id', $order->id)->where('id', (int) ($payload['change_id'] ?? 0))->first() : null;

        if ($order instanceof Order && $change !== null && (bool) $change->notify_customer) {
            // Optional and off by default (CK-028); the change is the step.
            $this->orderSms->send('delivery_date_changed', $order, 'change-'.$change->id, ['date' => CarbonImmutable::parse(substr((string) $change->new_date, 0, 10))->settings(['locale' => $order->locale])->isoFormat('LL')], unlessCancelled: true);
            $this->orderPush->send('delivery_date_changed', $order, 'change-'.$change->id, ['date' => CarbonImmutable::parse(substr((string) $change->new_date, 0, 10))->settings(['locale' => $order->locale])->isoFormat('LL')], unlessCancelled: true);
            $this->delivery->once($eventId, $order, new DeliveryDateChangedMail($order, $change->previous_date === null ? null : substr((string) $change->previous_date, 0, 10), substr((string) $change->new_date, 0, 10), (string) $change->note));
        }
    }
}
