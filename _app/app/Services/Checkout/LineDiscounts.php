<?php

declare(strict_types=1);

namespace App\Services\Checkout;

use App\Data\Checkout\DiscountedLines;
use App\Data\Pricing\PriceBreakdown;
use App\Data\Pricing\ValidConfiguration;
use App\Data\Promotions\CouponDiscount;
use App\Data\Regions\PriceQuote;
use App\Enums\ProductType;
use App\Models\CartItem;
use App\Services\Pricing\Allocation;
use App\Services\Pricing\PriceEntry;
use App\Services\Promotions\PromotionAllocator;
use App\Services\Regions\TaxCalculator;

/**
 * Puts each promotion's amounts on the order lines: VAT is worked out on what is left of a line (FYT-34). For a line measured with
 * VAT-included amounts (spec 062) the discount is taken from the typed amount and the VAT split out of what is left again, so at the
 * home rate the customer pays exactly the typed amount less the discount.
 */
final readonly class LineDiscounts
{
    public function __construct(private PromotionAllocator $allocator, private PromotionBasis $basis, private PriceEntry $entry, private TaxCalculator $taxes) {}

    /**
     * @param  array<int, array{item: CartItem, config: ValidConfiguration, breakdown: PriceBreakdown, quote: PriceQuote, net: int, tax: int, discount: int}>  $lines  keyed by line number, in cart order
     * @param  list<CouponDiscount>  $applied
     */
    public function apply(array $lines, array $applied, string $currencyCode): DiscountedLines
    {
        $allocatable = array_map(static fn (array $line): array => ['net' => $line['net'], 'discountable' => $line['config']->product->type !== ProductType::Service, 'dealer' => $line['breakdown']->isSpecialPriced()], array_values($lines));
        $perPromotion = array_map(fn (CouponDiscount $promotion): array => $this->allocator->sharesOf($promotion, $allocatable), $applied);
        $values = array_fill(0, count($applied), 0);
        $records = [];
        $anyDiscount = array_any($perPromotion, static fn (array $shares): bool => $shares !== []);

        $reduced = [];

        foreach (array_keys($lines) as $position => $lineNo) {
            $line = $lines[$lineNo];

            if (! $anyDiscount) {
                $reduced[$lineNo] = $line;

                continue;
            }

            $shares = array_map(static fn (array $byPosition): int => $byPosition[$position] ?? 0, $perPromotion);
            [$netDiscount, $tax] = $this->reduce($line, array_sum($shares), $currencyCode);
            $reduced[$lineNo] = ['discount' => $netDiscount, 'tax' => $tax] + $line;

            if ($netDiscount <= 0) {
                continue;
            }

            foreach (Allocation::byRatios($netDiscount, $shares) as $index => $amount) {
                if ($amount > 0) {
                    $values[$index] += $amount;
                    $records[] = ['line_no' => $lineNo, 'promotion_id' => $applied[$index]->promotionId, 'offer_id' => $applied[$index]->offerId, 'amount_minor' => $amount];
                }
            }
        }

        $valued = [];

        foreach ($applied as $index => $promotion) {
            $valued[] = $promotion->valued($values[$index]);
        }

        return new DiscountedLines($reduced, $valued, $records);
    }

    /**
     * The VAT of a new net amount of a line at the line's own rate.
     *
     * @param  array{quote: PriceQuote}  $line
     */
    public function taxOn(array $line, int $netMinor): int
    {
        return $this->taxes->atRate($netMinor, $line['quote']->tax);
    }

    /**
     * @param  array{config: ValidConfiguration, breakdown: PriceBreakdown, quote: PriceQuote, net: int, tax: int}  $line
     * @return array{0: int, 1: int} the net discount and the VAT of what is left
     */
    private function reduce(array $line, int $share, string $currencyCode): array
    {
        $vat = $line['quote']->tax;
        $typed = $this->basis->typedUnit($line['breakdown'], $currencyCode);

        if ($typed === null) {
            return [$share, $this->taxes->atRate($line['net'] - $share, $vat)];
        }

        if ($share === 0) {
            return [0, $line['tax']];
        }

        $left = $typed * $line['quote']->quantity - $share;
        $homeRate = $this->entry->homeRate($line['config']->product);
        $netLeft = $this->entry->netOf($left, $homeRate);

        return [$line['net'] - $netLeft, $vat->hasSameRateAs($homeRate) ? $left - $netLeft : $this->taxes->atRate($netLeft, $vat)];
    }
}
