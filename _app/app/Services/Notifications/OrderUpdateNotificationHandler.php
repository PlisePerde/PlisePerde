<?php

declare(strict_types=1);

namespace App\Services\Notifications;

use App\Contracts\OutboxHandler;
use App\Enums\OrderStatus;
use App\Enums\ShipmentStatus;
use App\Mail\OrderUpdateMail;
use App\Mail\PartialShipmentMail;
use App\Models\Order;
use App\Services\Messaging\Templates\TemplateStates;
use Illuminate\Support\Facades\DB;

/**
 * Customer e-mail for a package event (KRG-33), once per event (OrderMailDelivery).
 */
final readonly class OrderUpdateNotificationHandler implements OutboxHandler
{
    public function __construct(private OrderMailDelivery $delivery, private TemplateStates $states) {}

    public function handle(string $eventId, array $payload): void
    {
        $order = Order::query()->where('public_id', (string) ($payload['order_public_id'] ?? ''))->first();

        if (! $order instanceof Order) {
            return;
        }

        $kind = (string) ($payload['status'] ?? '');
        $parameters = ['tracking' => (string) DB::table('shipments')->where('public_id', (string) ($payload['shipment_public_id'] ?? ''))->value('tracking_number')];

        if (! OrderUpdateMail::supports($kind)) {
            return;
        }

        // The last parcel's arrival makes the order delivered, and the order mail already says so (with the warranty): one message, not two (B-010).
        if ($kind === ShipmentStatus::Delivered->value && in_array($order->status, [OrderStatus::Delivered, OrderStatus::Completed], true)) {
            return;
        }

        $this->delivery->once($eventId, $order, $this->isPartial($order, $kind, (string) ($payload['shipment_public_id'] ?? '')) ? new PartialShipmentMail($order, $parameters['tracking']) : new OrderUpdateMail($order, $kind, $parameters));
    }

    /**
     * A parcel handed over while others of the same order still wait to be sent is a partial shipment, and says so when the manager turned that notice on (CK-028).
     */
    private function isPartial(Order $order, string $kind, string $shipmentPublicId): bool
    {
        return $kind === ShipmentStatus::HandedOver->value
            && $this->states->isEnabled('partial_shipment')
            && DB::table('shipments')->where('order_id', $order->id)->where('public_id', '!=', $shipmentPublicId)->where('status', ShipmentStatus::Created->value)->exists();
    }
}
