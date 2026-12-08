<?php

declare(strict_types=1);

namespace App\Services\Messaging;

use App\Settings\MessagingSettings;
use Carbon\CarbonImmutable;

/**
 * The quiet window of SMS and WhatsApp (BLD-36): `messaging.quiet_hours_start` to `messaging.quiet_hours_end`, which may wrap midnight.
 * All times passed in are already in the recipient's time zone.
 */
final readonly class QuietHours
{
    public function __construct(private MessagingSettings $messaging) {}

    /**
     * The moment the quiet window ends when $local falls inside it, otherwise null.
     */
    public function endIfInside(CarbonImmutable $local): ?CarbonImmutable
    {
        if (! $this->isInside($local)) {
            return null;
        }

        [$endHour, $endMinute] = $this->parse($this->messaging->quiet_hours_end);
        $resume = $local->setTime($endHour, $endMinute);

        return $resume->greaterThan($local) ? $resume : $resume->addDay();
    }

    /**
     * The latest moment a message with a deadline may be planned for (OTM-53): $local itself, unless it falls inside the quiet
     * window or less than $margin minutes before it. Then it is $margin minutes before the window, so a run that comes
     * every $margin minutes still sends before the window opens.
     */
    public function lastMomentBefore(CarbonImmutable $local, int $margin = 1): CarbonImmutable
    {
        $margin = max(1, $margin);

        if (! $this->isInside($local) && ! $this->isInside($local->addMinutes($margin))) {
            return $local;
        }

        [$startHour, $startMinute] = $this->parse($this->messaging->quiet_hours_start);
        // The window this moment belongs to, or the one it is about to run into.
        $reference = $this->isInside($local) ? $local : $local->addMinutes($margin);
        $start = $reference->setTime($startHour, $startMinute);

        return ($start->greaterThan($reference) ? $start->subDay() : $start)->subMinutes($margin);
    }

    private function isInside(CarbonImmutable $local): bool
    {
        [$startHour, $startMinute] = $this->parse($this->messaging->quiet_hours_start);
        [$endHour, $endMinute] = $this->parse($this->messaging->quiet_hours_end);
        $minute = $local->hour * 60 + $local->minute;
        $start = $startHour * 60 + $startMinute;
        $end = $endHour * 60 + $endMinute;

        if ($start === $end) {
            return false;
        }

        return $start < $end ? ($minute >= $start && $minute < $end) : ($minute >= $start || $minute < $end);
    }

    /**
     * @return array{int, int}
     */
    private function parse(string $time): array
    {
        [$hour, $minute] = array_map(intval(...), explode(':', $time));

        return [$hour, $minute];
    }
}
