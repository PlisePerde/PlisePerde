<?php

declare(strict_types=1);

namespace App\Data\Promotions;

/**
 * One applied promotion and what it takes off: `discountMinor` in the units of the cart basis it was measured on (net of VAT, or
 * the typed amounts with VAT of spec 062) and its share of each cart line (`lineShares`, position => amount). When the promotion
 * targets products, `linePositions` names the cart lines that carry the discount; null means every discountable line.
 */
final readonly class CouponDiscount
{
    /**
     * @param  list<int>|null  $linePositions
     * @param  array<int, int>  $lineShares  position => amount; empty when the discount is spread over the lines by their amounts
     */
    public function __construct(public int $promotionId, public ?int $codeId, public ?string $codeKey, public int $discountMinor, public bool $combinable = false, public bool $freeShipping = false, public bool $retailLinesOnly = false, public ?array $linePositions = null, public array $lineShares = [], public ?int $offerId = null) {}

    /**
     * The same promotion with its final value, e.g. the net amount the order records after VAT was split out.
     */
    public function valued(int $discountMinor): self
    {
        return new self($this->promotionId, $this->codeId, $this->codeKey, $discountMinor, $this->combinable, $this->freeShipping, $this->retailLinesOnly, $this->linePositions, $this->lineShares, $this->offerId);
    }
}
