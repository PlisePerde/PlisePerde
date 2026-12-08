<?php

declare(strict_types=1);

namespace App\Services\Checkout;

use App\Data\Checkout\CartReductions;
use App\Data\Checkout\DiscountedLines;
use App\Data\Promotions\CouponDiscount;
use App\Enums\OrderSource;
use App\Exceptions\Pricing\InvalidConfigurationException;
use App\Exceptions\Promotions\CouponException;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\FxRate;
use App\Models\Zone;
use App\Services\Cart\CartPricer;
use App\Services\Pricing\PriceDisplay;
use App\Services\Promotions\PromotionCustomerKey;
use App\Services\Promotions\PromotionTitles;
use App\Services\Regions\BaseCurrency;
use App\Services\Regions\ZoneCurrency;
use LogicException;

/**
 * What the cart and the payment page show as applied campaigns (KMP-03): the same prices, promotions and line arithmetic the order
 * is placed with, so the shown reduction is the one the order records. A code that cannot be used is left out here; placing the
 * order says why.
 */
final readonly class CartDiscountSummary
{
    public function __construct(
        private CartPricer $pricer,
        private OrderPromotions $promotions,
        private LineDiscounts $lineDiscounts,
        private PromotionTitles $titles,
        private ZoneCurrency $currency,
        private PriceDisplay $display,
        private BaseCurrency $baseCurrency,
    ) {}

    /**
     * Tries a code against the cart and lets its refusal through; the sums are read with for().
     *
     * @return bool false while the cart cannot be priced, so nothing can be said about the code
     *
     * @throws CouponException
     */
    public function check(Cart $cart, string $couponCode): bool
    {
        return $this->evaluate($cart, 0, null, $couponCode, null, null, strict: true) instanceof CartReductions;
    }

    public function for(Cart $cart, int $shippingNetMinor = 0, ?string $carrierCode = null, ?string $couponCode = null, ?string $email = null, ?string $phone = null): CartReductions
    {
        return $this->evaluate($cart, $shippingNetMinor, $carrierCode, $couponCode, $email, $phone, strict: false) ?? CartReductions::none();
    }

    /**
     * @return CartReductions|null null while a line or the zone cannot be priced
     */
    private function evaluate(Cart $cart, int $shippingNetMinor, ?string $carrierCode, ?string $couponCode, ?string $email, ?string $phone, bool $strict): ?CartReductions
    {
        $zone = Zone::query()->find($cart->zone_id);

        if (! $zone instanceof Zone) {
            return null;
        }

        $rate = $this->currency->rateOf($zone);

        if (! $this->baseCurrency->is($zone->currency_code) && ! $rate instanceof FxRate) {
            return null;
        }

        $lines = [];

        foreach (CartItem::query()->where('cart_id', $cart->id)->orderBy('id')->get()->values() as $number => $item) {
            try {
                $lines[$number + 1] = $this->pricer->price($item, $zone, $rate);
            } catch (InvalidConfigurationException|LogicException) {
                // A line that no longer holds, or a zone whose VAT is not decided yet: the page shows no reduction; ordering says why.
                return null;
            }
        }

        if ($lines === []) {
            return null;
        }

        $customerKey = PromotionCustomerKey::of($cart->user_id, $email, $phone);
        $apply = fn (?string $code): array => $this->promotions->applied($cart, $zone, $lines, $customerKey, $shippingNetMinor, $rate, $carrierCode, $code, OrderSource::Storefront->value, $email, $phone);

        try {
            $applied = $apply($couponCode);
        } catch (CouponException $exception) {
            if ($strict) {
                throw $exception;
            }

            $applied = $apply(null);
        }

        return $this->shown($this->lineDiscounts->apply($lines, $applied, $zone->currency_code), $lines, $zone);
    }

    /**
     * @param  array<int, array<string, mixed>>  $before
     */
    private function shown(DiscountedLines $discounted, array $before, Zone $zone): CartReductions
    {
        $withVat = $this->display->includesTax($zone);
        $gross = 0;
        $vat = 0;
        $perPromotion = [];

        foreach ($discounted->lines as $lineNo => $line) {
            $vatDrop = $line['discount'] > 0 ? (int) $before[$lineNo]['tax'] - $line['tax'] : 0;
            $vat += $vatDrop;
            $gross += $line['discount'] + $vatDrop;

            foreach ($discounted->records as $record) {
                if ($record['line_no'] === $lineNo) {
                    $share = $withVat && $line['discount'] > 0 ? intdiv($record['amount_minor'] * ($line['discount'] + $vatDrop) * 2 + $line['discount'], 2 * $line['discount']) : $record['amount_minor'];
                    $perPromotion[$record['promotion_id']] = ($perPromotion[$record['promotion_id']] ?? 0) + $share;
                }
            }
        }

        $titles = $this->titles->for(array_map(static fn (CouponDiscount $promotion): int => $promotion->promotionId, $discounted->applied), app()->getLocale());
        $rows = [];
        $freeShipping = false;

        foreach ($discounted->applied as $promotion) {
            $amount = $perPromotion[$promotion->promotionId] ?? 0;

            if ($amount > 0) {
                $rows[] = ['title' => $titles[$promotion->promotionId], 'amount_minor' => $amount, 'free_shipping' => false];
            }

            if ($promotion->freeShipping) {
                $freeShipping = true;
                $rows[] = ['title' => (string) __('checkout_pricing.free_shipping', ['name' => $titles[$promotion->promotionId]]), 'amount_minor' => 0, 'free_shipping' => true];
            }
        }

        $signature = hash('sha256', json_encode([array_map(static fn (CouponDiscount $promotion): array => [$promotion->promotionId, $promotion->discountMinor, $promotion->freeShipping], $discounted->applied)], JSON_THROW_ON_ERROR));

        return new CartReductions($rows, $withVat ? $gross : $discounted->discountMinor(), $gross, $vat, $freeShipping, $discounted->applied === [] ? '' : $signature, array_values(array_filter(array_map(static fn (CouponDiscount $promotion): ?string => $promotion->codeKey, $discounted->applied))));
    }
}
