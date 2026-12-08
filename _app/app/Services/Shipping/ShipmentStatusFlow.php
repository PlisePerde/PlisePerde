<?php

declare(strict_types=1);

namespace App\Services\Shipping;

use App\Enums\ShipmentStatus;

/**
 * The allowed shipment moves (docs/03-domain/shipping.md §2). Forward steps may be skipped, because polling and unordered
 * carrier events can miss an intermediate one (KRG-32); nothing moves backwards, only an unhanded label can be cancelled,
 * and delivered, returned and cancelled shipments are final.
 */
final class ShipmentStatusFlow
{
    /** @var array<string, list<string>> */
    private const array NEXT = [
        'created' => ['handed_over', 'in_transit', 'out_for_delivery', 'delivered', 'delivery_failed', 'cancelled'],
        'handed_over' => ['in_transit', 'out_for_delivery', 'delivered', 'delivery_failed', 'returned_to_sender'],
        'in_transit' => ['out_for_delivery', 'delivered', 'delivery_failed', 'returned_to_sender'],
        'out_for_delivery' => ['delivered', 'delivery_failed', 'returned_to_sender'],
        'delivery_failed' => ['out_for_delivery', 'delivered', 'returned_to_sender'],
        'delivered' => [],
        'returned_to_sender' => [],
        'cancelled' => [],
    ];

    public static function allows(string $from, string $to): bool
    {
        return in_array($to, self::NEXT[$from] ?? [], true);
    }

    /**
     * The statuses staff may record by hand for a parcel of a carrier without tracking (cancelling and the first hand-over have their own actions).
     *
     * @return list<ShipmentStatus>
     */
    public static function manualNext(string $from): array
    {
        $manual = array_diff(self::NEXT[$from] ?? [], [ShipmentStatus::Cancelled->value, ShipmentStatus::HandedOver->value, ShipmentStatus::Delivered->value]);

        return $from === ShipmentStatus::Created->value ? [] : array_values(array_map(ShipmentStatus::from(...), $manual));
    }
}
