<?php

declare(strict_types=1);

namespace App\Data\Promotions;

use App\Data\Pricing\ReferenceAmount;

/**
 * An unconditional product discount: the sale unit price (net, minor units; plus the typed sale price with VAT when the catalogue
 * holds VAT-included amounts, spec 062), the honest "price before" to strike through (null when the history does not support one)
 * and when the promotion starts and ends (feed `sale_price_effective_date`).
 */
final readonly class SalePrice
{
    public ?int $strikethroughNetMinor;

    public function __construct(public int $promotionId, public int $saleNetMinor, public ?ReferenceAmount $strikethrough, public ?string $endsAt, public ?int $saleEnteredMinor = null, public ?string $startsAt = null)
    {
        $this->strikethroughNetMinor = $strikethrough?->netMinor;
    }
}
