<?php

declare(strict_types=1);

namespace App\Data\Payments;

/**
 * What the carrier actually paid over for a cash-on-delivery order, as read from its report: the amount in minor units, the
 * day (Y-m-d on the shop's calendar) and the report or slip number.
 */
final readonly class CashCollection
{
    public function __construct(
        public ?int $amountMinor = null,
        public ?string $receivedOn = null,
        public ?string $reference = null,
        public ?string $note = null,
    ) {}
}
