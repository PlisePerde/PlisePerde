<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use App\Data\Checkout\CartReductions;
use App\Exceptions\Promotions\CouponException;
use App\Models\Cart;
use App\Services\Checkout\CartDiscountSummary;
use App\Services\Promotions\CouponAttempts;
use App\Services\Promotions\CouponCodeNormalizer;
use App\Settings\CartSettings;
use Livewire\Attributes\Locked;

/**
 * A code entered on the cart page (S-08). A code that holds is kept where the checkout reads the code of a coupon link, so
 * the order is priced with it; wrong codes count against the same limit as at checkout.
 */
trait EntersCartCoupon
{
    use ExplainsCouponRefusal;

    public string $couponInput = '';

    #[Locked]
    public ?string $appliedCoupon = null;

    public function mountEntersCartCoupon(): void
    {
        $stored = session()->get(config()->string('coupons.link_session_key'));
        $this->appliedCoupon = is_string($stored) && $stored !== '' ? $stored : null;
    }

    public function couponFieldShown(): bool
    {
        return app(CartSettings::class)->coupon_in_cart_enabled;
    }

    public function applyCartCoupon(): void
    {
        abort_unless($this->couponFieldShown(), 404);
        $this->resetErrorBag('couponInput');
        $cart = $this->cart;
        $code = CouponCodeNormalizer::normalize($this->couponInput);

        if (! $cart instanceof Cart) {
            return;
        }

        if ($code === '') {
            $this->addError('couponInput', (string) __('store.coupon.empty'));

            return;
        }

        $attempts = app(CouponAttempts::class);
        $visitor = [(string) request()->ip(), session()->getId()];

        if ($attempts->exhausted(...$visitor)) {
            $this->addError('couponInput', $attempts->refusalMessage(...$visitor));

            return;
        }

        try {
            if (! app(CartDiscountSummary::class)->check($cart, $code)) {
                $this->addError('couponInput', (string) __('store.checkout.unavailable'));

                return;
            }
        } catch (CouponException $exception) {
            $attempts->record(...$visitor);
            $this->addError('couponInput', $this->couponMessage($exception));

            return;
        }

        // A code that holds but loses to a better campaign takes nothing off: keeping it as "applied" would mislead the buyer.
        if (! app(CartDiscountSummary::class)->for($cart, couponCode: $code)->usesCode($code)) {
            $this->addError('couponInput', (string) __('store.coupon.not_applied'));

            return;
        }

        session()->put(config()->string('coupons.link_session_key'), $code);
        $this->appliedCoupon = $code;
        $this->couponInput = '';
        $this->dispatch('cart-coupon-changed');
    }

    public function removeCartCoupon(): void
    {
        session()->forget(config()->string('coupons.link_session_key'));
        $this->appliedCoupon = null;
        $this->resetErrorBag('couponInput');
        $this->dispatch('cart-coupon-changed');
    }

    protected function reductions(): CartReductions
    {
        $cart = $this->cart;

        return $cart instanceof Cart ? app(CartDiscountSummary::class)->for($cart, couponCode: $this->appliedCoupon) : CartReductions::none();
    }
}
