<?php

declare(strict_types=1);

namespace App\Services\Shipping;

use App\Contracts\ShippingProvider;
use App\Enums\ShipmentStatus;
use App\Models\Shipment;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Carriers without an API, where an operator may confirm delivery by hand (SPR-17): the shop's own carriers and any carrier
 * without a usable driver (nothing else could ever report its delivery). The test carrier counts only outside production.
 * Only a parcel that is on its way can be delivered.
 */
final readonly class ManualDelivery
{
    private const array ON_THE_WAY = [ShipmentStatus::HandedOver, ShipmentStatus::InTransit, ShipmentStatus::OutForDelivery];

    public function __construct(private ShipmentService $shipments, private AuditLogger $audit, private CarrierRegistry $carriers) {}

    public function allowsCarrier(Shipment $shipment): bool
    {
        if (in_array($shipment->carrier_code, config()->array('shipping.test_carriers'), true)) {
            return ! app()->isProduction();
        }

        return in_array($shipment->carrier_code, config()->array('shipping.manual_delivery_carriers'), true)
            || ! $this->carriers->find((string) $shipment->carrier_code) instanceof ShippingProvider;
    }

    public function isPossible(Shipment $shipment): bool
    {
        return $this->allowsCarrier($shipment) && in_array(ShipmentStatus::tryFrom($shipment->status), self::ON_THE_WAY, true);
    }

    /**
     * @throws LogicException when this shipment cannot be delivered by hand
     */
    public function confirm(Shipment $shipment, string $note, User $actor): void
    {
        $current = Shipment::query()->findOrFail($shipment->id);

        if (! $this->isPossible($current)) {
            throw new LogicException('This shipment cannot be marked delivered by hand.');
        }

        DB::transaction(function () use ($current, $note, $actor): void {
            $this->shipments->applyTracking($current->public_id, ShipmentStatus::Delivered->value);
            $this->audit->record('shipping', 'manual_delivery', 'Shipment marked delivered by hand', [
                'shipment' => $current->public_id,
                'carrier' => $current->carrier_code,
                'note' => $note,
            ], $current, $actor);
        });
    }

    /**
     * Records a later step of a parcel whose carrier has no API, with the staff note as audit trail.
     */
    public function recordStatus(Shipment $shipment, ShipmentStatus $status, string $note, User $actor): void
    {
        DB::transaction(function () use ($shipment, $status, $note, $actor): void {
            $this->shipments->applyTracking($shipment->public_id, $status->value);
            $this->audit->record('shipping', 'manual_status', 'Shipment status recorded by hand', ['shipment' => $shipment->public_id, 'status' => $status->value, 'note' => $note], $shipment, $actor);
        });
    }
}
