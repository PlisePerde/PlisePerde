<?php

declare(strict_types=1);

namespace App\Services\Shipping;

use App\Contracts\ShippingProvider;
use App\Data\Shipping\TrackingNotification;
use LogicException;

/**
 * A carrier without an API (`custom`, and any carrier whose driver is not available): staff type the tracking number
 * (KRG-26) and record the later steps by hand. It reports nothing by itself and never talks to a network.
 */
final readonly class ManualShippingProvider implements ShippingProvider
{
    public function __construct(private string $carrierCode, private string $trackingNumber) {}

    public function code(): string
    {
        return $this->carrierCode;
    }

    public function createShipment(string $dispatchKey, int $weightGrams): string
    {
        return $this->trackingNumber;
    }

    public function cancelShipment(string $trackingNumber): bool
    {
        return false;
    }

    public function createReturnShipment(string $trackingNumber, string $dispatchKey): string
    {
        throw new LogicException('A carrier without an API has no return shipment call; staff record the return by hand.');
    }

    public function trackingStatus(string $trackingNumber): string
    {
        return 'created';
    }

    public function label(string $trackingNumber): ?string
    {
        return null;
    }

    public function parseTrackingNotification(string $rawBody, string $signature): ?TrackingNotification
    {
        return null;
    }
}
