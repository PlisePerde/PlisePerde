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
     * Null without a threshold: an unset one never promises free shipping. remaining, threshold and start are the formatted amounts
     * the sentence and the bar's scale show.
     *
     * @return array{achieved: bool, percent: int, message: string, remaining: string, threshold: string, start: string}|null
     */
    public function for(int $thresholdMinor, int $currentMinor, string $currencyCode): ?array
    {
        if ($thresholdMinor <= 0) {
            return null;
        }

        $threshold = $thresholdMinor;
        $current = max(0, $currentMinor);
        $achieved = $current >= $threshold;

        $locale = app()->getLocale();
        $remaining = $this->formatter->formatMinor(max(0, $threshold - $current), $currencyCode, $locale);

        return [
            'achieved' => $achieved,
            'remaining' => $remaining,
            'threshold' => $this->formatter->formatMinor($threshold, $currencyCode, $locale),
            'start' => $this->formatter->formatMinor(0, $currencyCode, $locale),
            'percent' => $achieved ? self::FULL_PERCENT : intdiv($current * self::FULL_PERCENT, $threshold),
            'message' => $achieved
                ? __('commerce.shipping.achieved')
                : __('commerce.shipping.remaining', ['amount' => $remaining]),
        ];
    }
}
