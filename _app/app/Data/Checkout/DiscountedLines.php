<?php

declare(strict_types=1);

namespace App\Data\Checkout;

use App\Data\Pricing\PriceBreakdown;
use App\Data\Pricing\ValidConfiguration;
use App\Data\Promotions\CouponDiscount;
use App\Data\Regions\PriceQuote;
use App\Models\CartItem;

/**
 * Priced lines with their reductions: each line's net discount and VAT, the applied promotions valued at what they take off net,
 * and the record of which promotion took what from which line (`order_item_discounts`, SMK-05).
 */
final readonly class DiscountedLines
{
    /**
     * @param  array<int, array{item: CartItem, config: ValidConfiguration, breakdown: PriceBreakdown, quote: PriceQuote, net: int, tax: int, discount: int}>  $lines  keyed by line number
     * @param  list<CouponDiscount>  $applied
     * @param  list<array{line_no: int, promotion_id: int, offer_id: int|null, amount_minor: int}>  $records
     */
    public function __construct(public array $lines, public array $applied, public array $records) {}

    public function discountMinor(): int
    {
        return array_sum(array_column($this->lines, 'discount'));
    }

    public function taxMinor(): int
    {
        return array_sum(array_column($this->lines, 'tax'));
    }
}
