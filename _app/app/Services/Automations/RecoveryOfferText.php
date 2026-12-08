<?php

declare(strict_types=1);

namespace App\Services\Automations;

use App\Data\Automations\RecoveryCode;
use App\Services\Localization\MoneyFormatter;
use App\Services\Localization\ShopClock;
use App\Services\Regions\BaseCurrency;
use App\ValueObjects\Money;
use Illuminate\Support\Number;

/**
 * The words around a recovery code in the customer's language: what it is worth ("%10", "10%", "100,00 ₺") and until when it works.
 */
final readonly class RecoveryOfferText
{
    private const int BASIS_POINTS_PER_PERCENT = 100;

    private const int PERCENT_PRECISION = 2;

    public function __construct(private MoneyFormatter $money, private BaseCurrency $currency) {}

    public function value(RecoveryCode $code, string $locale): string
    {
        if ($code->type === 'percent') {
            $number = (string) Number::format($code->value / self::BASIS_POINTS_PER_PERCENT, maxPrecision: self::PERCENT_PRECISION, locale: $locale);

            return __('mail.abandoned_cart.discount_percent', ['value' => $number], $locale);
        }

        return $this->money->format(Money::ofMinor($code->value, $this->currency->code(), $this->currency->exponent()), $locale);
    }

    public function until(RecoveryCode $code, string $locale): string
    {
        return app(ShopClock::class)->deadline($code->endsAt, $locale);
    }
}
