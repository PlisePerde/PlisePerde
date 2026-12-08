<?php

declare(strict_types=1);

namespace App\Services\Cart;

use App\Data\Promotions\CartBasis;
use App\Data\Promotions\CartLine;
use App\Data\Promotions\CouponDiscount;
use App\Enums\ProductType;
use App\Exceptions\Pricing\InvalidConfigurationException;
use App\Exceptions\Promotions\CouponException;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\FxRate;
use App\Models\Zone;
use App\Services\Pricing\MoneyRounding;
use App\Services\Promotions\CouponService;
use App\Services\Promotions\PromotionAllocator;
use App\Services\Promotions\PromotionContexts;
use App\Services\Promotions\PromotionCustomerKey;
use Illuminate\Support\Facades\DB;
use LogicException;
use stdClass;

/**
 * The displayed (VAT included) total of a cart's products and samples after the automatic campaign and the entered coupon,
 * services left out: the base the free shipping threshold is compared with (KRG-10). It applies the same promotion rules
 * as the order itself; a coupon that does not apply simply reduces nothing here.
 */
final readonly class DiscountedCartTotal
{
    public function __construct(private CartPricer $pricer, private CouponService $coupons, private PromotionAllocator $allocator, private PromotionContexts $contexts, private MoneyRounding $rounding) {}

    /**
     * @throws LogicException|InvalidConfigurationException when a line cannot be priced
     */
    public function for(Cart $cart, Zone $zone, ?FxRate $rate, ?string $couponCode = null): int
    {
        $items = CartItem::query()->where('cart_id', $cart->id)->orderBy('id')->get();
        $types = DB::table('products')->whereIn('id', $items->pluck('product_id')->all())->pluck('type', 'id');
        $categories = DB::table('category_product')->whereIn('product_id', $items->pluck('product_id')->all())->get(['product_id', 'category_id'])->groupBy('product_id');
        $lines = [];
        $promotionLines = [];

        foreach ($items as $item) {
            if ($types->get($item->product_id) === ProductType::Service->value) {
                continue;
            }

            $line = $this->pricer->price($item, $zone, $rate);
            $position = count($lines);
            $lines[] = $line;
            $promotionLines[] = new CartLine(
                $position, $item->product_id, $line['breakdown']->variantId, array_values(($categories->get($item->product_id) ?? collect())->map(static fn (stdClass $row): int => (int) $row->category_id)->all()), $line['net'], $item->quantity,
                $line['breakdown']->unitNetMinor, ($line['breakdown']->billableAreaMm2 ?? 0) * $item->quantity, $line['breakdown']->isSpecialPriced(),
            );
        }

        $basis = CartBasis::fromLines($promotionLines);
        $shares = $this->allocator->allocate($this->promotions($cart, $zone, $basis, $couponCode), array_map(static fn (array $line): array => ['net' => $line['net'], 'discountable' => true, 'dealer' => $line['breakdown']->isSpecialPriced()], $lines));
        $total = 0;

        foreach ($lines as $position => $line) {
            $share = $shares[$position] ?? 0;

            if ($share === 0) {
                $total += $line['quote']->lineGrossMinor;

                continue;
            }

            $net = $line['net'] - $share;
            $vat = $line['quote']->tax;
            $total += $net + $this->rounding->ratio(bcmul((string) $net, (string) $vat->rateNumerator, 0), $vat->rateDenominator);
        }

        return $total;
    }

    /**
     * @return list<CouponDiscount>
     */
    private function promotions(Cart $cart, Zone $zone, CartBasis $basis, ?string $couponCode): array
    {
        $customerKey = PromotionCustomerKey::of($cart->user_id, null, null);
        $context = $this->contexts->for($zone->id, $cart->user_id, 'storefront');
        $retail = $basis->retail();
        $coupon = null;

        if ($couponCode !== null && $couponCode !== '') {
            try {
                $coupon = $this->coupons->check($couponCode, $basis, $zone->currency_code, $customerKey, $retail, $context);
            } catch (CouponException) {
                $coupon = null;
            }
        }

        $automatic = $this->coupons->bestAutomatic($basis, $zone->currency_code, $customerKey, 0, $retail, $context);

        if ($coupon instanceof CouponDiscount && $automatic instanceof CouponDiscount && (! $coupon->combinable || ! $automatic->combinable)) {
            return [$automatic->discountMinor > $coupon->discountMinor ? $automatic : $coupon];
        }

        return array_values(array_filter([$coupon, $automatic]));
    }
}
