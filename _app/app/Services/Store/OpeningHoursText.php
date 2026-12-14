<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Services\Localization\ShopClock;
use App\Services\Localization\SizeFormatter;
use App\Settings\ContactSettings;
use Carbon\CarbonImmutable;

/**
 * The shop's weekly opening hours (`contact.opening_hours`) as text, for the showroom page and the account help card.
 * Day names come from the calendar in the reader's language; the times are the ones typed in the settings.
 */
final readonly class OpeningHoursText
{
    public const array DAYS = ['mon' => 'monday', 'tue' => 'tuesday', 'wed' => 'wednesday', 'thu' => 'thursday', 'fri' => 'friday', 'sat' => 'saturday', 'sun' => 'sunday'];

    public function __construct(private ContactSettings $contact, private SizeFormatter $formatter) {}

    /**
     * The opening ranges of one day, written for the reader's language; empty when the shop is closed that day.
     */
    public function ofDay(string $day, string $locale): string
    {
        /** @var list<array{string, string}> $ranges */
        $ranges = $this->contact->opening_hours[$day] ?? [];

        return implode(', ', array_map(fn (array $range): string => $this->formatter->timeRange($range[0], $range[1], $locale), $ranges));
    }

    /**
     * The coming days whose hours differ from the week (`contact.special_hours`), written for the reader (HZM-32).
     *
     * @return list<array{date: string, hours: string}> hours empty when closed
     */
    public function specialDays(string $locale, int $horizonDays = 60): array
    {
        $first = app(ShopClock::class)->now()->startOfDay();
        $last = $first->addDays($horizonDays)->toDateString();
        $days = [];

        foreach ($this->contact->special_hours as $date => $ranges) {
            if (! is_string($date) || $date < $first->toDateString() || $date > $last || ! is_array($ranges)) {
                continue;
            }

            /** @var list<array{string, string}> $ranges */
            $days[$date] = [
                'date' => CarbonImmutable::parse($date)->settings(['locale' => $locale])->isoFormat('LL'),
                'hours' => implode(', ', array_map(fn (array $range): string => $this->formatter->timeRange($range[0], $range[1], $locale), $ranges)),
            ];
        }

        ksort($days);

        return array_values($days);
    }

    /**
     * Every day of the week in order, closed days included (hours empty), for the footer list.
     *
     * @return list<array{key: string, name: string, hours: string}>
     */
    public function week(string $locale): array
    {
        return array_map(fn (string $day): array => ['key' => $day, 'name' => $this->dayName($day, $locale), 'hours' => $this->ofDay($day, $locale)], array_keys(self::DAYS));
    }

    /**
     * Open days only, consecutive days with the same hours on one line ("Pazartesi–Cuma: 09:00–18:00").
     *
     * @return list<string>
     */
    public function lines(string $locale): array
    {
        return array_map(static fn (array $row): string => $row['days'].': '.$row['hours'], $this->rows($locale));
    }

    /**
     * The same groups with the days and the hours apart, for a two column list.
     *
     * @return list<array{days: string, hours: string}>
     */
    public function rows(string $locale): array
    {
        /** @var list<array{string, string, string}> $groups first day, last day, hours */
        $groups = [];
        $open = null;

        foreach (array_keys(self::DAYS) as $day) {
            $hours = $this->ofDay($day, $locale);

            if ($open !== null && $hours === $open[2]) {
                $open[1] = $day;

                continue;
            }

            if ($open !== null) {
                $groups[] = $open;
            }

            $open = $hours === '' ? null : [$day, $day, $hours];
        }

        if ($open !== null) {
            $groups[] = $open;
        }

        return array_map(fn (array $group): array => [
            'days' => $this->dayName($group[0], $locale).($group[1] === $group[0] ? '' : '–'.$this->dayName($group[1], $locale)),
            'hours' => $group[2],
        ], $groups);
    }

    private function dayName(string $day, string $locale): string
    {
        return CarbonImmutable::parse(self::DAYS[$day], 'UTC')->settings(['locale' => $locale])->isoFormat('dddd');
    }
}
