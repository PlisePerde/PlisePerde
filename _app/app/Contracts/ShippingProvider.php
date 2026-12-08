<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Data\Shipping\TrackingNotification;

/**
 * One carrier. Statuses are normalized to the shipment status set (KRG-31); the mapping lives in the driver.
 */
interface ShippingProvider
{
    public function code(): string;

    /**
     * Creates the carrier shipment and returns its tracking number. The same dispatch key must return the same number (KRG-25).
     */
    public function createShipment(string $dispatchKey, int $weightGrams): string;

    /**
     * Cancels a shipment that has not left the carrier yet; returns true when the carrier now holds it as cancelled. Asking again
     * for a cancelled shipment is not an error (ENT-11).
     */
    public function cancelShipment(string $trackingNumber): bool;

    /**
     * Creates the carrier's return shipment for a delivered one and returns the return tracking number. The same dispatch key
     * must return the same number.
     */
    public function createReturnShipment(string $trackingNumber, string $dispatchKey): string;

    /**
     * @return string a shipment status such as in_transit or delivered
     */
    public function trackingStatus(string $trackingNumber): string;

    /**
     * The carrier's own label as PDF bytes (KRG-26), or null when the carrier does not issue one and the shop prints its own.
     */
    public function label(string $trackingNumber): ?string;

    /**
     * Verifies the carrier's signature over the raw body and returns the event, or null when the signature is invalid or the
     * body unreadable (ENT-11). The signature scheme is the carrier's own.
     */
    public function parseTrackingNotification(string $rawBody, string $signature): ?TrackingNotification;
}
