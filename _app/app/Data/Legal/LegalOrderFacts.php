<?php

declare(strict_types=1);

namespace App\Data\Legal;

use App\Enums\PaymentMethod;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use stdClass;

/**
 * The buyer and order data a legal text is filled with. The same shape is read from a stored order and built from the order
 * about to be placed, so the text shown before the pay button and the stored copy are made by one path (MSF-02, YSL-19).
 */
final readonly class LegalOrderFacts
{
    /**
     * @param  stdClass|null  $contact  first_name, last_name, phone, email
     * @param  stdClass|null  $shipping  the address columns of `order_addresses`
     * @param  stdClass|null  $billing  the address columns of `order_addresses`
     * @param  Collection<int, stdClass>  $lines  in line order: line_no, item_kind, product_title_snapshot, width_mm, height_mm, variant_title_snapshot, options_snapshot, quantity, unit_price_snapshot_minor, discount_minor, net_minor, tax_minor, total_minor, is_withdrawal_exempt
     * @param  Collection<int, stdClass>  $taxLines  of the order lines in line order, then of shipping: rate_numerator, rate_denominator, tax_minor
     */
    public function __construct(
        public string $locale,
        public string $orderNumber,
        public CarbonInterface $placedAt,
        public string $currencyCode,
        public int $currencyExponent,
        public ?stdClass $contact,
        public ?stdClass $shipping,
        public ?stdClass $billing,
        public Collection $lines,
        public Collection $taxLines,
        public int $subtotalMinor,
        public int $shippingNetMinor,
        public int $shippingTaxMinor,
        public int $codFeeMinor,
        public int $discountMinor,
        public int $totalMinor,
        public PaymentMethod $paymentMethod,
        public ?string $promisedDeliveryDate,
        /** The order's VAT mode (`domestic`, `exempt`, `custom`), which picks the VAT words of the pre-information (BLG-29). */
        public string $taxMode,
    ) {}

    /**
     * The same facts under another order number: before the order exists the text says the number comes with the order.
     */
    public function numbered(string $orderNumber): self
    {
        return new self(...[...get_object_vars($this), 'orderNumber' => $orderNumber]);
    }
}
