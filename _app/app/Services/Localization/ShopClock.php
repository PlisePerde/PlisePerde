<?php

declare(strict_types=1);

namespace App\Services\Localization;

use App\Settings\GeneralSettings;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * The current moment on the shop's wall clock (`general.timezone`). Data is stored in UTC; a "day" a person picks in a report or
 * a document screen is the shop's day, so defaults like "today" must come from here and never from the UTC date: between local
 * midnight and the UTC midnight the two dates differ.
 */
final readonly class ShopClock
{
    public function __construct(private GeneralSettings $general) {}

    public function now(): CarbonImmutable
    {
        return CarbonImmutable::now($this->general->timezone);
    }

    public function today(): string
    {
        return $this->now()->toDateString();
    }

    /**
     * A stored UTC moment as the panels write it: the shop's wall clock in the fixed regional pattern (27.11.2026 17:00), whatever
     * the application locale is, so a hand-built value reads like the columns beside it.
     */
    public function panelDateTime(CarbonInterface|string $moment): string
    {
        return CarbonImmutable::parse($moment)->setTimezone($this->general->timezone)->format(config()->string('regional.date_time_format'));
    }

    /**
     * A stored UTC moment as the shop's date in the reader's long preset (`LL`; Turkish is numeric by config/regional.php: 27.11.2026).
     */
    public function longDate(CarbonInterface|string $moment, ?string $locale = null): string
    {
        return $this->written($moment, 'LL', $locale);
    }

    /**
     * The same with the shop's wall-clock time (`LLL`), for deadlines and appointment times.
     */
    public function longDateTime(CarbonInterface|string $moment, ?string $locale = null): string
    {
        return $this->written($moment, 'LLL', $locale);
    }

    /**
     * A payment, offer or order deadline: date and time, plus the zone for readers of another language, so a deadline is never
     * read in the wrong time zone (translation.md section 6). Turkish readers share the shop's clock.
     */
    public function deadline(CarbonInterface|string $moment, ?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $local = CarbonImmutable::parse($moment)->setTimezone($this->general->timezone);
        $text = $this->written($local, 'L LT', $locale);

        return $locale === app(Locales::class)->default()->code ? $text : $text.' (UTC'.$local->format('P').')';
    }

    private function written(CarbonInterface|string $moment, string $format, ?string $locale): string
    {
        return CarbonImmutable::parse($moment)->setTimezone($this->general->timezone)->settings(['locale' => $locale ?? app()->getLocale()])->isoFormat($format);
    }

    /**
     * A stored UTC moment as the shop's calendar date in the reader's language (`L`: 27.11.2026 in tr, 11/27/2026 in en), so a view
     * never carries a fixed date pattern.
     */
    public function displayDate(CarbonInterface|string $moment, ?string $locale = null): string
    {
        return CarbonImmutable::parse($moment)->setTimezone($this->general->timezone)->settings(['locale' => $locale ?? app()->getLocale()])->isoFormat('L');
    }

    /**
     * The same day as `displayDate()` in the machine form a `<time datetime>` carries (YYYY-MM-DD), so the two never differ by
     * the shop's time zone.
     */
    public function machineDate(CarbonInterface|string $moment): string
    {
        return CarbonImmutable::parse($moment)->setTimezone($this->general->timezone)->toDateString();
    }

    /**
     * The shop's calendar month of a stored UTC moment (2026-12), the key a list groups its entries by.
     */
    public function monthKey(CarbonInterface|string $moment): string
    {
        return CarbonImmutable::parse($moment)->setTimezone($this->general->timezone)->format('Y-m');
    }

    /**
     * The same month written in the reader's language, standalone form ("Aralık 2026", "December 2026").
     */
    public function monthName(CarbonInterface|string $moment, ?string $locale = null): string
    {
        return $this->written($moment, 'MMMM YYYY', $locale);
    }
}
