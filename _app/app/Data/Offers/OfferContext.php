<?php

declare(strict_types=1);

namespace App\Data\Offers;

/**
 * Where an offer is about to be shown and what the visitor already has: the placement, the products in play (cart lines, the page's
 * product or the ordered lines), the price zone when known, the delivery address when known and the signed-in member's active customer group (KMP-40, KMP-41, KMP-44).
 */
final readonly class OfferContext
{
    /**
     * @param  list<int>  $productIds  the products that trigger offers and are never offered back
     */
    public function __construct(
        public string $placement,
        public array $productIds,
        public ?int $zoneId = null,
        public ?int $provinceId = null,
        public ?int $districtId = null,
        public ?int $customerGroupId = null,
    ) {}
}
