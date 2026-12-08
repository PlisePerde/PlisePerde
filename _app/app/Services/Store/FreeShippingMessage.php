<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Services\Localization\MoneyFormatter;

/**
 * How far a basket is from the free-shipping threshold, written for the bar: the share reached, whether it is reached and the sentence that says so.
 * The amount is written by the one money formatter, so a view never formats money itself.
 */
final readonly class FreeShippingMessage
{
    private const int FULL_PERCENT = 100;

    public function __construct(private MoneyFormatter $formatter) {}

    /**
     * @return array{achieved: bool, percent: int, message: string}|null null without a threshold: an unset one never promises free shipping
     */
    public function for(int $thresholdMinor, int $currentMinor, string $currencyCode): ?array
    {
        if ($thresholdMinor <= 0) {
            return null;
        }

        $threshold = $thresholdMinor;
        $current = max(0, $currentMinor);
        $achieved = $current >= $threshold;

        return [
            'achieved' => $achieved,
            'percent' => $achieved ? self::FULL_PERCENT : intdiv($current * self::FULL_PERCENT, $threshold),
            'message' => $achieved
                ? __('commerce.shipping.achieved')
                : __('commerce.shipping.remaining', ['amount' => $this->formatter->formatMinor($threshold - $current, $currencyCode, app()->getLocale())]),
        ];
    }
}
