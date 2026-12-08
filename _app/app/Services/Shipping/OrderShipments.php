<?php

declare(strict_types=1);

namespace App\Services\Shipping;

use App\Contracts\ShippingProvider;
use App\Data\Shipping\ParcelRecord;
use App\Enums\OrderStatus;
use App\Exceptions\Shipping\ShipmentNotAllowedException;
use App\Models\Order;
use App\Models\ShippingCarrier;
use App\Models\User;
use App\Services\Audit\AuditLogger;

/**
 * The staff entry to shipments of an order (SPR-13): which lines still have to go out, which carriers can take them and the
 * creation of one package. A carrier with an API driver makes the tracking number; without one the staff type it. Creating the
 * shipment never marks the order shipped; the hand-over on the shipment does (KRG-27).
 */
final readonly class OrderShipments
{
    public function __construct(private ShipmentService $shipments, private ShipmentPlanner $planner, private CarrierRegistry $carriers, private AuditLogger $audit, private CarrierNames $names) {}

    /**
     * Order lines with goods that are not yet in any live package (ShipmentPlanner::remaining); services never ship.
     *
     * @return array<int, array{name: string, remaining: int}> order_item_id => line
     */
    public function unshipped(int $orderId): array
    {
        return array_map(static fn (array $line): array => ['name' => $line['title'], 'remaining' => $line['remaining']], $this->planner->remaining($orderId));
    }

    public function isPossible(Order $order): bool
    {
        return in_array($order->status, [OrderStatus::Packed, OrderStatus::Shipped], true) && $this->unshipped($order->id) !== [];
    }

    /**
     * @return array<string, string> carrier code => name
     */
    public function carrierOptions(): array
    {
        $options = ShippingCarrier::query()->where('is_active', true)->orderBy('sort_order')->pluck('name', 'code_key')->all();

        foreach ($this->carriers->all() as $code => $driver) {
            $options[$code] ??= $this->names->of($code);
        }

        return $options;
    }

    public function needsTrackingNumber(string $carrierCode): bool
    {
        return ! $this->carriers->find($carrierCode) instanceof ShippingProvider;
    }

    /**
     * One measured parcel. The same dispatch key returns the same shipment (KRG-25).
     *
     * @param  array<int, int>  $quantities  order_item_id => quantity in this package
     *
     * @throws ShipmentNotAllowedException the order is not ready, the carrier is unknown, a tracking number is missing or a line would ship more than ordered
     */
    public function create(Order $order, string $carrierCode, array $quantities, ?string $trackingNumber, string $dispatchKey, ParcelRecord $parcel, User $actor): string
    {
        $quantities = array_filter($quantities, static fn (int $quantity): bool => $quantity > 0);

        if (! array_key_exists($carrierCode, $this->carrierOptions()) || $quantities === []) {
            throw ShipmentNotAllowedException::incomplete();
        }

        $driver = $this->carriers->find($carrierCode);

        if (! $driver instanceof ShippingProvider) {
            $tracking = trim((string) $trackingNumber);

            if ($tracking === '') {
                throw ShipmentNotAllowedException::trackingNumberRequired();
            }

            $driver = new ManualShippingProvider($carrierCode, $tracking);
        }

        $publicId = $this->shipments->create($order, $quantities, $driver, $dispatchKey, parcel: $parcel);
        $this->audit->record('shipping', 'shipment_created', 'Shipment created from the order', ['order' => $order->public_id, 'shipment' => $publicId, 'carrier' => $carrierCode], $order, $actor);

        return $publicId;
    }
}
