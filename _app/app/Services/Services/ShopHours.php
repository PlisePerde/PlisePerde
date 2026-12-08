<?php

declare(strict_types=1);

namespace App\Services\Services;

use App\Services\Cache\RequestMemo;
use App\Services\Localization\ShopClock;
use App\Settings\ContactSettings;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * When the shop and its teams work (HZM-16, HZM-34): the day's `contact.special_hours` entry wins over the weekly
 * `contact.opening_hours`; a holiday of the shared holiday calendar that affects installation closes the day, a half holiday
 * ends it early. All times are the shop's local time.
 */
final readonly class ShopHours
{
    private const array DAY_KEYS = [1 => 'mon', 2 => 'tue', 3 => 'wed', 4 => 'thu', 5 => 'fri', 6 => 'sat', 7 => 'sun'];

    public function __construct(private ContactSettings $contact, private RequestMemo $memo, private ShopClock $clock) {}

    /**
     * @return list<array{string, string}> opening ranges ("09:00", "18:00") of the day; empty when closed
     */
    public function rangesOn(CarbonInterface $day): array
    {
        $date = $day->toDateString();
        $special = $this->contact->special_hours;
        /** @var list<array{string, string}> $ranges */
        $ranges = array_key_exists($date, $special) ? $special[$date] : ($this->contact->opening_hours[self::DAY_KEYS[$day->dayOfWeekIso]] ?? []);
        $holiday = $this->holidays()[$date] ?? null;

        if ($holiday === false) {
            return [];
        }

        if ($holiday === true) {
            $end = config()->string('appointments.half_holiday_ends_at');
            $ranges = array_values(array_filter(array_map(static fn (array $range): array => [$range[0], min($range[1], $end)], $ranges), static fn (array $range): bool => $range[0] < $range[1]));
        }

        return $ranges;
    }

    public function isOpen(CarbonInterface $day): bool
    {
        return $this->rangesOn($day) !== [];
    }

    /**
     * The day parts a visitor may prefer on a day: those that share time with an opening range.
     *
     * @return list<string>
     */
    public function dayPartsOn(CarbonInterface $day): array
    {
        $ranges = $this->rangesOn($day);
        $parts = [];

        foreach (array_keys(config()->array('appointments.slot_start_hour')) as $part) {
            $span = config()->array('appointments.slot_ranges')[$part] ?? null;
            // A part without configured hours is offered on every open day.
            $overlaps = static fn (array $range): bool => ! is_array($span) || ($range[0] < $span[1] && $range[1] > $span[0]);

            if (array_filter($ranges, $overlaps) !== []) {
                $parts[] = (string) $part;
            }
        }

        return $parts;
    }

    /**
     * Whether a visit lies wholly inside one opening range of its day (shop time).
     */
    public function covers(CarbonInterface $start, CarbonInterface $end): bool
    {
        $timezone = $this->clock->now()->getTimezone();
        $from = CarbonImmutable::instance($start)->setTimezone($timezone);
        $to = CarbonImmutable::instance($end)->setTimezone($timezone);

        if (! $from->isSameDay($to)) {
            return false;
        }

        foreach ($this->rangesOn($from) as [$opens, $closes]) {
            if ($from->format('H:i') >= $opens && $to->format('H:i') <= $closes) {
                return true;
            }
        }

        return false;
    }

    /**
     * The open days from the first allowed one, for the date lists of the request forms.
     *
     * @return list<CarbonImmutable>
     */
    public function openDays(CarbonImmutable $first, int $horizonDays): array
    {
        $days = [];

        for ($offset = 0; $offset <= $horizonDays; $offset++) {
            $day = $first->addDays($offset);

            if ($this->dayPartsOn($day) !== []) {
                $days[] = $day;
            }
        }

        return $days;
    }

    /**
     * @return list<string> the closed dates (Y-m-d) in the window, for a date picker
     */
    public function closedDates(CarbonImmutable $first, int $horizonDays): array
    {
        $closed = [];

        for ($offset = 0; $offset <= $horizonDays; $offset++) {
            $day = $first->addDays($offset);

            if ($this->dayPartsOn($day) === []) {
                $closed[] = $day->toDateString();
            }
        }

        return $closed;
    }

    /**
     * @return array<string, bool> date => true for a half holiday, false for a full day off
     */
    private function holidays(): array
    {
        return $this->memo->remember('shop-hours:holidays', static function (): array {
            $dates = [];

            foreach (DB::table('holidays')->where('affects_installation', true)->get(['holiday_date', 'is_half_day']) as $holiday) {
                $date = substr((string) $holiday->holiday_date, 0, 10);
                $dates[$date] = ($dates[$date] ?? true) && (bool) $holiday->is_half_day;
            }

            return $dates;
        });
    }
}
