<?php

declare(strict_types=1);

namespace App\Services\Checkout;

use App\Data\Checkout\CheckoutData;
use App\Data\Checkout\DiscountedLines;
use App\Data\Pricing\PriceBreakdown;
use App\Data\Pricing\ValidConfiguration;
use App\Data\Promotions\CouponDiscount;
use App\Data\Promotions\PromotionRequest;
use App\Data\Regions\PriceQuote;
use App\Enums\OrderSource;
use App\Enums\ProductType;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\FxRate;
use App\Models\OrderShippingDiscount;
use App\Models\Zone;
use App\Services\Pricing\Allocation;
use App\Services\Promotions\CampaignResolver;
use App\Services\Promotions\CouponService;
use App\Services\Promotions\PromotionContexts;

/**
 * The reductions of an order being placed: the coupon and the automatic campaigns the combination rules choose, their share of
 * every line, and their redemption. An exchange takes no coupon and no campaign (IAD-60); its only reduction is the credit of the
 * returned lines (IAD-56).
 */
final readonly class OrderPromotions
{
    public function __construct(private CouponService $coupons, private CampaignResolver $resolver, private PromotionContexts $contexts, private PromotionBasis $basis, private LineDiscounts $lineDiscounts) {}

    /**
     * @param  array<int, array{item: CartItem, config: ValidConfiguration, breakdown: PriceBreakdown, quote: PriceQuote, net: int, tax: int, discount: int}>  $lines  keyed by line number
     */
    public function apply(Cart $cart, CheckoutData $data, Zone $zone, array $lines, string $customerKey, int $shippingGross, ?FxRate $rate, ?string $carrierCode): DiscountedLines
    {
        if ($data->source === OrderSource::Exchange->value) {
            return $this->exchangeCredit($lines, $data);
        }

        $applied = $this->applied($cart, $zone, $lines, $customerKey, $shippingGross, $rate, $carrierCode, $data->couponCode, $data->source, $data->email, $data->phone);

        return $this->lineDiscounts->apply($lines, $applied, $zone->currency_code);
    }

    /**
     * The promotions that apply to these lines, before they are put on them.
     *
     * @param  array<int, array{config: ValidConfiguration, breakdown: PriceBreakdown, quote: PriceQuote, net: int}>  $lines
     * @return list<CouponDiscount>
     */
    public function applied(Cart $cart, Zone $zone, array $lines, string $customerKey, int $shippingGross, ?FxRate $rate, ?string $carrierCode, ?string $couponCode, string $source, ?string $email, ?string $phone): array
    {
        $basis = $this->basis->of($lines, $zone->currency_code);
        $context = $this->contexts->for($zone->id, $cart->user_id, $source, $email, $phone);
        $request = new PromotionRequest($basis, $zone->currency_code, $customerKey, $basis->retail(), $context, $rate, $carrierCode);
        $candidates = $couponCode !== null && $couponCode !== '' ? [$this->coupons->candidate($couponCode, $request)] : [];
        $candidates = [...$candidates, ...$this->coupons->automaticCandidates($request)];

        return $this->resolver->resolve($candidates, $shippingGross);
    }

    /**
     * @param  list<CouponDiscount>  $applied
     * @param  list<string>  $buyerKeys
     */
    public function redeem(array $applied, int $orderId, string $customerKey, int $shippingDiscount, array $buyerKeys = []): void
    {
        $redemptions = [];

        foreach ($applied as $promotion) {
            $value = $promotion->freeShipping && $promotion->discountMinor === 0 ? $shippingDiscount : $promotion->discountMinor;

            // A free shipping promotion on an order without a shipping charge takes nothing, so it uses nothing up.
            if ($value > 0) {
                $redemptions[] = ['coupon' => $promotion, 'value_minor' => $value];
            }
        }

        $this->coupons->redeemAll($redemptions, $orderId, $customerKey, $buyerKeys);
        $this->explainShippingDiscount($applied, $orderId, $shippingDiscount);
    }

    /**
     * Writes which promotion paid the shipping discount (`order_shipping_discounts`, ADR-0390). One free shipping promotion carries
     * the whole amount; the sum always equals `orders.shipping_discount_minor`.
     *
     * @param  list<CouponDiscount>  $applied
     */
    private function explainShippingDiscount(array $applied, int $orderId, int $shippingDiscount): void
    {
        if ($shippingDiscount <= 0) {
            return;
        }

        foreach ($applied as $promotion) {
            if ($promotion->freeShipping) {
                OrderShippingDiscount::query()->create(['order_id' => $orderId, 'promotion_id' => $promotion->promotionId, 'amount_minor' => $shippingDiscount]);

                return;
            }
        }
    }

    /**
     * @param  array<int, array{item: CartItem, config: ValidConfiguration, breakdown: PriceBreakdown, quote: PriceQuote, net: int, tax: int, discount: int}>  $lines
     */
    private function exchangeCredit(array $lines, CheckoutData $data): DiscountedLines
    {
        return new DiscountedLines($this->spread($lines, $data->exchangeCreditNetMinor), [], []);
    }

    /**
     * Takes a net amount off the goods lines in proportion to what each still costs, never below zero and never off a
     * service line, and works the VAT out again.
     *
     * @param  array<int, array{item: CartItem, config: ValidConfiguration, breakdown: PriceBreakdown, quote: PriceQuote, net: int, tax: int, discount: int}>  $lines
     * @return array<int, array{item: CartItem, config: ValidConfiguration, breakdown: PriceBreakdown, quote: PriceQuote, net: int, tax: int, discount: int}>
     */
    private function spread(array $lines, int $amountMinor): array
    {
        $weights = array_map(static fn (array $line): int => $line['config']->product->type === ProductType::Service ? 0 : max($line['net'] - $line['discount'], 0), array_values($lines));
        $discount = min(array_sum($weights), max(0, $amountMinor));

        if ($discount > 0) {
            $shares = Allocation::byRatios($discount, $weights);

            foreach (array_keys($lines) as $position => $lineNo) {
                $lines[$lineNo]['discount'] += $shares[$position];
                $lines[$lineNo]['tax'] = $this->lineDiscounts->taxOn($lines[$lineNo], $lines[$lineNo]['net'] - $lines[$lineNo]['discount']);
            }
        }

        return $lines;
    }
}
