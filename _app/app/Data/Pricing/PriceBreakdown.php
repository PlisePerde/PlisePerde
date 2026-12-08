<?php

declare(strict_types=1);

namespace App\Data\Pricing;

use App\Data\Regions\PriceQuote;

/**
 * Every figure of one price calculation, minor units of the base currency (`regions.base_currency`). Cart lines and order items copy
 * it (FYT-10). `listUnitNetMinor`, `unitNetMinor`, `lineNetMinor` and `groupDiscountMinor` are always net of VAT. `baseMinor` and the
 * option lines are the amounts as the catalogue holds them: net, or (spec 062, `tax.prices_include_tax`) with the home VAT in them, in
 * which case `enteredUnitMinor` is the unit price with that VAT and the net figures were split out of it.
 * VAT, currency and campaign figures live in {@see PriceQuote} and the order rows.
 */
final readonly class PriceBreakdown
{
    /**
     * @param  list<OptionLine>  $optionLines
     */
    public function __construct(
        public int $productId,
        public int $variantId,
        public int $priceVersion,
        public int $policyVersion,
        public string $strategy,
        public ?int $billableAreaMm2,
        public int $baseMinor,
        public array $optionLines,
        public int $listUnitNetMinor,
        public int $unitNetMinor,
        public int $quantity,
        public int $lineNetMinor,
        public int $groupDiscountMinor = 0,
        public ?int $groupDiscountBp = null,
        public ?int $billedWidthMm = null,
        public ?int $billedHeightMm = null,
        public bool $groupPriceListed = false,
        public ?int $enteredUnitMinor = null,
        public ?int $matrixId = null,
    ) {}

    /**
     * The unit price as typed in the catalogue with the home VAT in it, or the net price when the catalogue holds net amounts.
     */
    public function typedUnitMinor(): int
    {
        return $this->enteredUnitMinor ?? $this->unitNetMinor;
    }

    /**
     * True when a dealer price applies to the line, from a group price list entry or a percentage rule (B2B-18).
     */
    public function isDealerPriced(): bool
    {
        return $this->groupPriceListed || $this->groupDiscountMinor > 0;
    }

    /**
     * True when the line does not carry the retail price: a dealer price. A code that does not combine
     * with dealer prices leaves such a line alone (B2B-16).
     */
    public function isSpecialPriced(): bool
    {
        return $this->isDealerPriced();
    }

    /**
     * True when the priced size differs from the entered one, so the page tells the visitor how it was rounded.
     */
    public function isSizeRounded(?int $enteredWidthMm, ?int $enteredHeightMm): bool
    {
        return $this->billedWidthMm !== null && $this->billedHeightMm !== null
            && ($this->billedWidthMm !== $enteredWidthMm || $this->billedHeightMm !== $enteredHeightMm);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'product_id' => $this->productId,
            'variant_id' => $this->variantId,
            'price_version' => $this->priceVersion,
            'policy_version' => $this->policyVersion,
            'strategy' => $this->strategy,
            'billable_area_mm2' => $this->billableAreaMm2,
            'base_minor' => $this->baseMinor,
            'option_lines' => array_map(static fn (OptionLine $line): array => $line->toArray(), $this->optionLines),
            'list_unit_net_minor' => $this->listUnitNetMinor,
            'unit_net_minor' => $this->unitNetMinor,
            'quantity' => $this->quantity,
            'line_net_minor' => $this->lineNetMinor,
            'group_discount_minor' => $this->groupDiscountMinor,
            'group_discount_bp' => $this->groupDiscountBp,
            'billed_width_mm' => $this->billedWidthMm,
            'billed_height_mm' => $this->billedHeightMm,
            'group_price_listed' => $this->groupPriceListed,
            'entered_unit_minor' => $this->enteredUnitMinor,
            'matrix_id' => $this->matrixId,
        ];
    }
}
