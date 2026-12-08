<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Services\Localization\MoneyFormatter;
use App\Services\Regions\BaseCurrency;
use App\Settings\ShippingSettings;
use App\ValueObjects\Money;

/**
 * The token `{free_shipping_threshold}` in a text of the shop stands for the free-shipping threshold of the shipping settings, so
 * a promise on a page cannot drift from the amount the cart really uses.
 */
final readonly class FreeShippingToken
{
    public const string TOKEN = '{free_shipping_threshold}';

    public function __construct(private ShippingSettings $shipping, private BaseCurrency $currency, private MoneyFormatter $money) {}

    /**
     * @return string|null null when the text names the threshold and the shop has none
     */
    public function fill(string $text, string $locale): ?string
    {
        if (! str_contains($text, self::TOKEN)) {
            return $text;
        }

        $threshold = $this->shipping->free_shipping_thresholds[$this->currency->code()] ?? null;

        if (! is_int($threshold) || $threshold <= 0) {
            return null;
        }

        $amount = $this->money->format(Money::ofMinor($threshold, $this->currency->code(), $this->currency->exponentOf($this->currency->code())), $locale);

        return str_replace(self::TOKEN, $amount, $text);
    }
}
