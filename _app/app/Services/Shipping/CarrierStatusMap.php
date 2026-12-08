<?php

declare(strict_types=1);

namespace App\Services\Shipping;

use App\Enums\ShipmentStatus;

/**
 * A carrier driver's table from its own status codes to the shared shipment statuses (KRG-31). A code the table does not know
 * is never guessed: it maps to null and the shipment keeps its current status, so a new carrier code cannot move an order.
 */
final readonly class CarrierStatusMap
{
    /**
     * @param  array<int|string, string>  $table  carrier code => shared status
     */
    public function __construct(private array $table)
    {
        foreach ($table as $status) {
            if (! in_array($status, ShipmentStatus::values(), true)) {
                throw new \InvalidArgumentException("Unknown shipment status [{$status}] in a carrier status table.");
            }
        }
    }

    public function normalize(string|int $carrierCode): ?string
    {
        return $this->table[trim((string) $carrierCode)] ?? null;
    }
}
