<?php

declare(strict_types=1);

namespace App\Services\Shipping;

use App\Data\Notifications\StaffNotice;
use App\Data\Notifications\StaffNoticeLevel;
use App\Enums\ShipmentStatus;
use App\Models\Order;
use App\Models\User;
use App\Services\Notifications\StaffAlerts;
use App\Services\Outbox\Outbox;
use Illuminate\Support\Facades\DB;

/**
 * What a shipment status change tells people: the customer about the hand-over, the delivery round, the delivery and a
 * failed attempt (KRG-33), staff and the order's notes about a failed or returned parcel (KRG-34). A change that also
 * moved the order is already announced by the order mail, so no second mail goes for it.
 */
final readonly class ShipmentEvents
{
    private const array CUSTOMER = [ShipmentStatus::HandedOver, ShipmentStatus::OutForDelivery, ShipmentStatus::Delivered, ShipmentStatus::DeliveryFailed];

    private const array PROBLEMS = [ShipmentStatus::DeliveryFailed, ShipmentStatus::ReturnedToSender];

    public function __construct(private Outbox $outbox, private StaffAlerts $alerts) {}

    public function changed(Order $order, string $shipmentPublicId, ShipmentStatus $status, bool $orderMoved): void
    {
        if (in_array($status, self::CUSTOMER, true) && ! $orderMoved) {
            $this->outbox->publish('shipment.status_changed', 'shipment:'.$shipmentPublicId, ['v' => 1, 'order_public_id' => $order->public_id, 'shipment_public_id' => $shipmentPublicId, 'status' => $status->value]);
        }

        if (! in_array($status, self::PROBLEMS, true)) {
            return;
        }

        $locale = config()->string('app.locale');
        $tracking = (string) DB::table('shipments')->where('public_id', $shipmentPublicId)->value('tracking_number');
        $message = (string) __('admin_operations.shipment.'.$status->value, ['order' => $order->order_number, 'tracking' => $tracking], $locale);
        DB::table('order_notes')->insert(['order_id' => $order->id, 'author_user_id' => null, 'visibility' => 'internal', 'body' => $message, 'created_at' => now()]);

        DB::afterCommit(function () use ($message): void {
            $this->alerts->send(new StaffNotice($message, StaffNoticeLevel::Warning), static fn (User $user): bool => $user->can('change_order_status') && $user->can('ViewAny:Shipment'));
        });
    }
}
