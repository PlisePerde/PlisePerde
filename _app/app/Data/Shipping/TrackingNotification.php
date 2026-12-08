<?php

declare(strict_types=1);

namespace App\Data\Shipping;

use Carbon\CarbonImmutable;

/**
 * A carrier tracking notification whose signature the driver has verified. The status is already normalized (KRG-31);
 * null means the carrier code is unknown and the shipment keeps its status.
 */
final readonly class TrackingNotification
{
    public function __construct(
        public string $eventKey,
        public string $trackingNumber,
        public ?string $status,
        public CarbonImmutable $occurredAt,
    ) {}
}
