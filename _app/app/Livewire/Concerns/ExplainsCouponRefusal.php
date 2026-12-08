<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use App\Exceptions\Promotions\CouponException;
use App\Services\Localization\MoneyFormatter;
use App\Services\Regions\BaseCurrency;

/**
 * The sentence a visitor reads when a code is refused, on the cart and at checkout.
 */
trait ExplainsCouponRefusal
{
    private function couponMessage(CouponException $exception): string
    {
        // Every refusal that would say something about the code itself reads the same (KMP-38).
        if ($exception->reason !== 'minimum' || $exception->minimumSubtotalMinor === null) {
            return (string) __($exception->messageKey());
        }

        $currency = app(BaseCurrency::class);
        $amount = app(MoneyFormatter::class)->formatMinor($exception->minimumSubtotalMinor, $currency->code(), app()->getLocale());

        return (string) __('storefront_states.coupon_min', ['amount' => $amount]);
    }
}
