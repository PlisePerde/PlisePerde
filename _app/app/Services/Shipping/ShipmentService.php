<?php

declare(strict_types=1);

namespace App\Services\Shipping;

use App\Contracts\ShippingProvider;
use App\Data\Shipping\ParcelRecord;
use App\Data\Shipping\TrackingNotification;
use App\Enums\OrderStatus;
use App\Enums\ProductType;
use App\Enums\ShipmentStatus;
use App\Exceptions\Shipping\ShipmentNotAllowedException;
use App\Models\Order;
use App\Services\Audit\StaffActivity;
use App\Services\Orders\OrderStatusTransitionService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Shipments of an order. Creating one never marks the order shipped (KRG-27); the first hand-over does (SPR-13).
 * Tracking follows ShipmentStatusFlow, never backwards (KRG-32); the order is delivered by OrderDeliveryCompletion (KRG-30).
 * Polling and carrier webhooks both arrive through applyTracking, so a status change has one code path.
 */
final readonly class ShipmentService
{
    public function __construct(private OrderStatusTransitionService $transitions, private ShipmentLabelStore $labels, private OrderDeliveryCompletion $completion, private ShipmentEvents $events, private ShipmentEventLog $history) {}

    /**
     * @param  array<int, int>  $quantities  order_item_id => quantity in this package
     * @param  ParcelRecord|null  $parcel  the measured package, saved with the shipment (KRG-24); its weight wins over $weightGrams
     * @return string public id; the same dispatch key returns the same shipment
     */
    public function create(Order $order, array $quantities, ShippingProvider $carrier, string $dispatchKey, ?int $weightGrams = null, ?ParcelRecord $parcel = null): string
    {
        $weightGrams = $parcel->parcel->weightG ?? $weightGrams;
        $shipment = DB::transaction(function () use ($order, $quantities, $carrier, $dispatchKey, $weightGrams, $parcel): object {
            // The order is locked first: a parallel request with the same dispatch key waits here and then finds the shipment the first one made.
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);
            $existing = DB::table('shipments')->where('dispatch_key', $dispatchKey)->first();

            if ($existing !== null) {
                return $existing;
            }

            if (! in_array($locked->status, [OrderStatus::Packed, OrderStatus::Shipped], true)) {
                throw ShipmentNotAllowedException::orderNotReady();
            }

            if ($quantities === []) {
                throw ShipmentNotAllowedException::emptyShipment();
            }

            foreach ($quantities as $itemId => $quantity) {
                $ordered = (int) DB::table('order_items')->where('order_id', $locked->id)->where('id', $itemId)->where('item_kind', '<>', ProductType::Service->value)->value('quantity');
                // A cancelled or returned parcel does not count: its quantity is sent again with a new shipment (KRG-34).
                $shipped = (int) DB::table('shipment_items')->join('shipments', 'shipments.id', '=', 'shipment_items.shipment_id')->where('shipment_items.order_item_id', $itemId)->whereNotIn('shipments.status', [ShipmentStatus::Cancelled->value, ShipmentStatus::ReturnedToSender->value])->sum('shipment_items.quantity');

                if ($quantity <= 0 || $shipped + $quantity > $ordered) {
                    throw ShipmentNotAllowedException::exceedsOrdered($itemId);
                }
            }

            $now = now();
            $id = DB::table('shipments')->insertGetId([
                'public_id' => Str::upper((string) Str::ulid()),
                'order_id' => $locked->id,
                'status' => 'created',
                'method' => 'carrier',
                'carrier_code' => $carrier->code(),
                'dispatch_key' => $dispatchKey,
                'weight_g' => $weightGrams,
                ...($parcel?->columns() ?? []),
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            foreach ($quantities as $itemId => $quantity) {
                DB::table('shipment_items')->insert(['shipment_id' => $id, 'order_id' => $locked->id, 'order_item_id' => $itemId, 'quantity' => $quantity]);
            }

            return DB::table('shipments')->where('id', $id)->firstOrFail();
        });

        $tracking = $shipment->tracking_number;

        if ($tracking === null) {
            $tracking = $carrier->createShipment($dispatchKey, $weightGrams ?? 0);
            DB::table('shipments')->where('id', $shipment->id)->whereNull('tracking_number')->update(['tracking_number' => $tracking, 'updated_at' => now()]);
        }

        $this->labels->capture((string) $shipment->public_id, $carrier, (string) $tracking);

        return (string) $shipment->public_id;
    }

    /**
     * The carrier received the package: the shipment is handed over and the order becomes shipped on the first one.
     */
    public function handOver(string $publicId, ?int $actorId = null): void
    {
        $this->applyStatus($publicId, 'handed_over', $actorId);
    }

    /**
     * Applies a normalized carrier status unless it would move the shipment backwards. A carrier event (webhook) is applied
     * once: the same event key again, or an event older than the last one applied, changes nothing (KRG-32).
     */
    public function applyTracking(string $publicId, string $status, ?TrackingNotification $event = null, ?int $actorId = null): void
    {
        $this->applyStatus($publicId, $status, $actorId, $event);
    }

    /**
     * Cancels a label whose parcel was not handed over yet (shipping.md §2).
     *
     * @throws ShipmentNotAllowedException
     */
    public function cancel(string $publicId): void
    {
        DB::transaction(function () use ($publicId): void {
            $shipment = DB::table('shipments')->where('public_id', $publicId)->lockForUpdate()->firstOrFail();

            if (! ShipmentStatusFlow::allows((string) $shipment->status, ShipmentStatus::Cancelled->value)) {
                throw ShipmentNotAllowedException::notCancellable();
            }

            DB::table('shipments')->where('id', $shipment->id)->update(['status' => ShipmentStatus::Cancelled->value, 'updated_at' => now()]);
        });
    }

    private function applyStatus(string $publicId, string $status, ?int $actorId, ?TrackingNotification $event = null): void
    {
        DB::transaction(function () use ($publicId, $status, $actorId, $event): void {
            // The order root is locked first, as every path does (STK-38, DBA-17).
            $order = Order::query()->lockForUpdate()->findOrFail((int) DB::table('shipments')->where('public_id', $publicId)->value('order_id'));
            $shipment = DB::table('shipments')->where('public_id', $publicId)->lockForUpdate()->firstOrFail();

            if ($event instanceof TrackingNotification) {
                if (! $this->isNewEvent($shipment, $event)) {
                    return;
                }

                DB::table('shipments')->where('id', $shipment->id)->update(['tracking_event_key' => $event->eventKey, 'tracking_event_at' => $event->occurredAt->utc()->toDateTimeString()]);
                // Every carrier event is history, also one that moves nothing (Q-03).
                $this->history->record($shipment->id, ShipmentEventLog::CARRIER_WEBHOOK, $status, $event->occurredAt, $event->eventKey);
            }

            if (! ShipmentStatusFlow::allows((string) $shipment->status, $status)) {
                return;
            }

            if (! $event instanceof TrackingNotification) {
                $this->history->record($shipment->id, $actorId === null ? ShipmentEventLog::CARRIER_POLL : ShipmentEventLog::STAFF, $status, now(), null, $actorId);
            }

            if ($actorId !== null) {
                app(StaffActivity::class)->record($actorId, 'shipping', 'status_changed', 'Shipment status changed by staff', ['shipment' => $publicId, 'order' => $order->public_id, 'from' => (string) $shipment->status, 'to' => $status]);
            }

            $now = now();
            // Conditional on the status read under the lock (DBC-27): a move never lands on a shipment that changed meanwhile.
            DB::table('shipments')->where('id', $shipment->id)->where('status', $shipment->status)->update([
                'status' => $status,
                'shipped_at' => $status === ShipmentStatus::HandedOver->value ? $now : $shipment->shipped_at,
                'delivered_at' => $status === ShipmentStatus::Delivered->value ? $now : $shipment->delivered_at,
                'updated_at' => $now,
            ]);

            if ($status === ShipmentStatus::HandedOver->value && $order->status === OrderStatus::Packed) {
                $this->transitions->transition($order, OrderStatus::Shipped, 'handed_to_carrier', $actorId === null ? 'carrier' : 'admin', $actorId, $actorId === null ? null : 'handed over to carrier');
            }

            $before = $order->status;

            if ($status === ShipmentStatus::Delivered->value) {
                $this->completion->attempt($order, 'carrier_delivered', 'carrier', $actorId);
            }

            $this->events->changed($order, (string) $shipment->public_id, ShipmentStatus::from($status), $before !== Order::query()->whereKey($order->id)->firstOrFail()->status);
        });
    }

    private function isNewEvent(\stdClass $shipment, TrackingNotification $event): bool
    {
        if ($shipment->tracking_event_key === $event->eventKey) {
            return false;
        }

        return $shipment->tracking_event_at === null || ! $event->occurredAt->lessThan(CarbonImmutable::parse((string) $shipment->tracking_event_at, 'UTC'));
    }
}
