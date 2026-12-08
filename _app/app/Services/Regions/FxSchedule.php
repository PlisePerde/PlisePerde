<?php

declare(strict_types=1);

namespace App\Services\Regions;

use App\Settings\RegionSettings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;

/**
 * When the daily rate read runs (BLG-16): on business days of the rate source, the first time at exactly `regions.fx_update_time`;
 * when it fails, again every `fx.retry_interval_minutes`, at most `fx.max_attempts` times that day. The scheduler asks every minute.
 */
final readonly class FxSchedule
{
    /** The count of a day is only read on that day; it is kept a little longer. */
    private const int ATTEMPT_MEMORY_DAYS = 2;

    public function __construct(private RegionSettings $regions) {}

    public function isDue(): bool
    {
        $now = CarbonImmutable::now(config()->string('fx.timezone'));

        if ($now->isWeekend() || $now->lt($now->setTimeFromTimeString($this->regions->fx_update_time))) {
            return false;
        }

        $day = $this->day($now);

        if ($day['done'] || $day['attempts'] >= config()->integer('fx.max_attempts')) {
            return false;
        }

        return $day['last'] === null || $now->getTimestamp() >= $day['last'] + config()->integer('fx.retry_interval_minutes') * 60;
    }

    /**
     * Counts one run; a run without a failed currency ends the day's work.
     */
    public function record(bool $succeeded): void
    {
        $now = CarbonImmutable::now(config()->string('fx.timezone'));
        $day = $this->day($now);

        Cache::put($this->key($now), ['attempts' => $day['attempts'] + 1, 'last' => $now->getTimestamp(), 'done' => $succeeded], $now->addDays(self::ATTEMPT_MEMORY_DAYS));
    }

    /**
     * @return array{attempts: int, last: int|null, done: bool}
     */
    private function day(CarbonImmutable $now): array
    {
        /** @var array{attempts: int, last: int|null, done: bool} $day */
        $day = Cache::get($this->key($now), ['attempts' => 0, 'last' => null, 'done' => false]);

        return $day;
    }

    private function key(CarbonImmutable $now): string
    {
        return 'fx:schedule:'.$now->toDateString();
    }
}
