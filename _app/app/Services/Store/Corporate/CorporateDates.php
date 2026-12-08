<?php

declare(strict_types=1);

namespace App\Services\Store\Corporate;

use App\Services\Localization\ShopClock;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * The parts of a date the corporate components draw (the day and month block of an event, a time of day), always in the shop's
 * time zone and the reader's language.
 */
final readonly class CorporateDates
{
    public function __construct(private ShopClock $clock) {}

    /**
     * @return array{iso: string, day: string, month: string, year: string, weekday: string, time: string, long: string}
     */
    public function parts(CarbonInterface|string $moment, ?string $locale = null): array
    {
        $locale ??= app()->getLocale();
        $local = CarbonImmutable::parse($moment)->setTimezone($this->clock->now()->getTimezone())->settings(['locale' => $locale]);

        return [
            'iso' => $local->toIso8601String(),
            'day' => $local->isoFormat('D'),
            'month' => $local->isoFormat('MMM'),
            'year' => $local->isoFormat('YYYY'),
            'weekday' => $local->isoFormat('dddd'),
            'time' => $local->isoFormat('LT'),
            'long' => $this->clock->longDate($local, $locale),
        ];
    }
}
