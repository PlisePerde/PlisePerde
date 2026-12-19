<?php

declare(strict_types=1);

namespace App\Services\Operations\Scheduling;

use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Collection;

/**
 * The schedule of a hosting without `proc_open` (ADR-0859): each command runs in the cron process itself, the short ones first, so a
 * queue worker or a warm-up never holds back the every-minute work.
 */
final class InProcessSchedule extends Schedule
{
    public static function isNeeded(): bool
    {
        return ! function_exists('proc_open');
    }

    /**
     * @param  string  $command
     * @param  array<array-key, mixed>  $parameters
     */
    #[\Override]
    public function exec($command, array $parameters = []): Event
    {
        if ($parameters !== []) {
            $command .= ' '.$this->compileParameters($parameters);
        }

        $this->events[] = $event = new InProcessEvent($this->eventMutex, $command, $this->timezone);

        $this->mergePendingAttributes($event);

        return $event;
    }

    /**
     * @param  Application  $app
     * @return Collection<int, Event>
     */
    #[\Override]
    public function dueEvents($app): Collection
    {
        return parent::dueEvents($app)->sortBy(static fn (Event $event): int => $event instanceof InProcessEvent && $event->isLong() ? 1 : 0)->values();
    }
}
