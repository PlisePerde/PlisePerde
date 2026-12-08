<?php

declare(strict_types=1);

namespace App\Data\Promotions;

/**
 * One discountable cart line as a promotion sees it: what it is (product, variant, categories) and what it is worth.
 * The position is the line's place in the whole cart, so a share can be handed back to the right line.
 */
final readonly class CartLine
{
    /**
     * @param  list<int>  $categoryIds  every category of the product
     */
    public function __construct(
        public int $position,
        public int $productId,
        public int $variantId,
        public array $categoryIds,
        public int $netMinor,
        public int $quantity,
        public int $unitNetMinor,
        public int $areaMm2,
        public bool $dealer,
        public bool $service = false,
    ) {}

    /**
     * The same line worth another amount (what is left of it after an earlier discount stage).
     */
    public function worth(int $netMinor): self
    {
        return new self($this->position, $this->productId, $this->variantId, $this->categoryIds, $netMinor, $this->quantity, $this->unitNetMinor, $this->areaMm2, $this->dealer, $this->service);
    }
}
