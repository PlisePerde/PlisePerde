<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Enums\PaymentMethod;
use App\Models\Cart;
use App\Services\Regions\BaseCurrency;
use App\Settings\PaymentSettings;
use Illuminate\Support\Facades\DB;

/**
 * The payment methods a region offers (SPT-27, ODM-01, ODM-27): the card provider that is ready, and bank transfer only while it is
 * on and an account exists for the region's currency. The checkout shows exactly this list, so a method that cannot be completed
 * in a currency is never offered.
 */
final readonly class AvailablePaymentMethods
{
    public function __construct(private PaymentSettings $settings, private EnabledCardMethod $card, private BankTransferPayments $transfers, private BaseCurrency $baseCurrency, private DomesticZones $zones) {}

    /**
     * The methods of a cart: card payment (iyzico, PayTR) only in a domestic region (personas.md: the EU pays by bank transfer
     * or orders on WhatsApp), the rest as forCurrency() says.
     *
     * @return list<PaymentMethod> in display order
     */
    public function forCart(?Cart $cart): array
    {
        $methods = $this->forCurrency($this->currencyOf($cart));

        return $cart instanceof Cart && ! $this->zones->isDomestic($cart->zone_id)
            ? array_values(array_filter($methods, static fn (PaymentMethod $method): bool => ! $method->isCard()))
            : $methods;
    }

    /**
     * @return list<PaymentMethod> in display order
     */
    public function forCurrency(string $currencyCode): array
    {
        $methods = [];
        $card = $this->card->current();

        if ($card instanceof PaymentMethod) {
            $methods[] = $card;
        }

        if ($this->settings->bank_transfer_enabled && $this->transfers->hasAccountIn($currencyCode)) {
            $methods[] = PaymentMethod::BankTransfer;
        }

        return $methods;
    }

    /**
     * The currency a cart is paid in: its zone's currency, or the shop's base currency while there is no cart.
     */
    public function currencyOf(?Cart $cart): string
    {
        return $cart instanceof Cart ? (string) DB::table('zones')->where('id', $cart->zone_id)->value('currency_code') : $this->baseCurrency->code();
    }
}
