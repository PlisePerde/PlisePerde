<?php

declare(strict_types=1);

namespace App\Data\Services;

/**
 * One purchasable service next to a made-to-measure line: what it is, its price per unit and whether this address can take it.
 */
final readonly class ServiceOffer
{
    /**
     * @param  'installation'|'measurement'  $kind
     * @param  'outside_area'|'select_district'|'abroad'|null  $unavailableReason
     */
    public function __construct(
        public string $kind,
        public int $productId,
        public string $name,
        public int $unitNetMinor,
        public bool $perUnit,
        public bool $available,
        public ?string $unavailableReason,
        public ?int $enteredUnitMinor = null,
    ) {}

    /**
     * Net total of the service next to a line of `$quantity` pieces: charged per piece or once.
     */
    public function lineNetMinor(int $quantity): int
    {
        return $this->perUnit ? $this->unitNetMinor * $quantity : $this->unitNetMinor;
    }
}
