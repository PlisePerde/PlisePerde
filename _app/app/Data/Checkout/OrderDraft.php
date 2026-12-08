<?php

declare(strict_types=1);

namespace App\Data\Checkout;

use App\Data\Pricing\PriceBreakdown;
use App\Data\Pricing\ValidConfiguration;
use App\Data\Promotions\CouponDiscount;
use App\Data\Regions\PriceQuote;
use App\Data\Shipping\ShippingOffer;
use App\Models\CartItem;
use App\Models\FxRate;
use App\Models\Zone;
use Carbon\CarbonInterface;

/**
 * The server's own pricing of an order before anything is written: lines, reductions, shipping, tax, totals and delivery day.
 * The payment page's legal preview and the placed order both start from this one calculation (MSF-02, MSF-06).
 */
final readonly class OrderDraft
{
    /**
     * @param  array<int, array{item: CartItem, config: ValidConfiguration, breakdown: PriceBreakdown, quote: PriceQuote, net: int, tax: int, discount: int}>  $lines  keyed by line number
     * @param  list<CouponDiscount>  $applied
     * @param  array{code: string, numerator: int, denominator: int}|null  $shippingRate
     */
    public function __construct(
        public Zone $zone,
        public ?FxRate $rate,
        public int $currencyExponent,
        public array $lines,
        public int $subtotalMinor,
        public int $discountMinor,
        public ?ShippingOffer $offer,
        public int $shippingGrossMinor,
        public int $shippingDiscountMinor,
        public int $shippingTaxMinor,
        public ?array $shippingRate,
        public array $applied,
        public string $customerKey,
        public ?CarbonInterface $promisedDate,
        public ?CarbonInterface $requestedDate,
        public int $taxMinor,
        public ?int $provinceId,
        public ?int $districtId,
        /** @var list<array{line_no: int, promotion_id: int, offer_id: int|null, amount_minor: int}> */
        public array $discountRecords = [],
        /** @var list<string> one-way keys of the buyer's e-mail and phone */
        public array $buyerKeys = [],
        public int $fxMarginBasisPoints = 0,
    ) {}

    public function shippingNetMinor(): int
    {
        return $this->shippingGrossMinor - $this->shippingDiscountMinor;
    }

    public function totalMinor(): int
    {
        return $this->subtotalMinor - $this->discountMinor + $this->shippingNetMinor() + $this->taxMinor;
    }
}
