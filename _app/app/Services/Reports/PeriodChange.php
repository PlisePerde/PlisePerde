<?php

declare(strict_types=1);

namespace App\Services\Reports;

use Carbon\CarbonImmutable;

/**
 * The period of the same length just before a chosen one, and how a figure changed against it in basis points (CC-03).
 */
final class PeriodChange
{
    private const int BASIS_POINTS = 10000;

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public static function previous(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $days = (int) $from->startOfDay()->diffInDays($to->startOfDay()) + 1;

        return [$from->subDays($days), $to->subDays($days)];
    }

    /**
     * Rounded half away from zero; null when there was nothing to compare with.
     */
    public static function basisPoints(int $now, int $before): ?int
    {
        if ($before <= 0) {
            return null;
        }

        $difference = $now - $before;
        $share = intdiv(abs($difference) * self::BASIS_POINTS * 2 + $before, 2 * $before);

        return $difference < 0 ? -$share : $share;
    }
}
