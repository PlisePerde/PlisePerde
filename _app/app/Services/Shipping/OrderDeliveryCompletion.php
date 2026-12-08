<?php

declare(strict_types=1);

namespace App\Services\Shipping;

use App\Enums\AppointmentStatus;
use App\Enums\OrderStatus;
use App\Enums\ProductType;
use App\Enums\ShipmentStatus;
use App\Models\Order;
use App\Services\Orders\OrderStatusTransitionService;
use App\Services\Warranty\WarrantyRegistry;
use Illuminate\Support\Facades\DB;

/**
 * The one "every delivery is done" rule of an order (KRG-30, SPR-15): with parcels, every physical line is covered by
 * delivered parcels, no parcel is still on its way (a returned one does not count as sent) and no installation visit is
 * still open; without any parcel the installation team carries the goods, and its completed visit is the delivery.
 */
final readonly class OrderDeliveryCompletion
{
    private const array CLOSED_PARCELS = [ShipmentStatus::Delivered, ShipmentStatus::Cancelled, ShipmentStatus::ReturnedToSender];

    private const array CLOSED_VISITS = [AppointmentStatus::Completed, AppointmentStatus::Cancelled];

    public function __construct(private OrderStatusTransitionService $transitions, private WarrantyRegistry $warranty) {}

    /**
     * Moves a shipped order to delivered when nothing is left to deliver. Call it inside the transaction that holds the order lock.
     */
    public function attempt(Order $order, string $reasonCode, string $actorType, ?int $actorId = null): bool
    {
        if ($order->status !== OrderStatus::Shipped || ! $this->isComplete($order->id)) {
            return false;
        }

        $delivered = $this->transitions->transition($order, OrderStatus::Delivered, $reasonCode, $actorType, $actorId);

        // HZM-42: the warranty start is written in the same transaction as the delivery, not when the certificate is first asked for.
        $this->warranty->register($delivered);

        return true;
    }

    public function isComplete(int $orderId): bool
    {
        if (DB::table('appointments')->where('order_id', $orderId)->where('kind', 'installation')->whereNotIn('status', array_column(self::CLOSED_VISITS, 'value'))->exists()) {
            return false;
        }

        $parcels = DB::table('shipments')->where('order_id', $orderId)->where('status', '<>', ShipmentStatus::Cancelled->value);

        if (! (clone $parcels)->exists()) {
            return DB::table('appointments')->where('order_id', $orderId)->where('kind', 'installation')->where('status', AppointmentStatus::Completed->value)->exists();
        }

        if ((clone $parcels)->whereNotIn('status', array_column(self::CLOSED_PARCELS, 'value'))->exists()) {
            return false;
        }

        return ! DB::table('order_items as i')->where('i.order_id', $orderId)->where('i.item_kind', '<>', ProductType::Service->value)
            ->whereRaw('i.quantity > (select coalesce(sum(s.quantity), 0) from shipment_items s join shipments p on p.id = s.shipment_id where s.order_item_id = i.id and p.status = ?)', [ShipmentStatus::Delivered->value])
            ->exists();
    }
}
