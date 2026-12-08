<?php

declare(strict_types=1);

namespace App\Data\Regions;

/**
 * A priced line in a zone's currency: net, each VAT component and gross are converted and rounded separately,
 * and gross is the sum of the converted parts (FYT-37).
 */
final readonly class PriceQuote
{
    public function __construct(
        public string $currencyCode,
        public int $unitNetMinor,
        public TaxLine $tax,
        public int $unitGrossMinor,
        public int $quantity,
        public int $lineNetMinor,
        public int $lineTaxMinor,
        public int $lineGrossMinor,
    ) {}
}
