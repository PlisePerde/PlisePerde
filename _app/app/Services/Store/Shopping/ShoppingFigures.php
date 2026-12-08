<?php

declare(strict_types=1);

namespace App\Services\Store\Shopping;

use App\Services\Localization\MoneyFormatter;
use App\ValueObjects\Money;

/**
 * The amounts and shares the shopping components write inside a sentence, in the reader's language: an amount through the one
 * money formatter and a whole percent in the language's own pattern. A view never formats a figure itself.
 */
final readonly class ShoppingFigures
{
    private const int BASIS_POINTS_PER_PERCENT = 100;

    public function __construct(private MoneyFormatter $formatter) {}

    public function money(Money $amount): string
    {
        return $this->formatter->format($amount, app()->getLocale());
    }

    public function percent(int $wholePercent): string
    {
        return $this->formatter->percent($wholePercent * self::BASIS_POINTS_PER_PERCENT, app()->getLocale());
    }
}
