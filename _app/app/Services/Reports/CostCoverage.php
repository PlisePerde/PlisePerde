<?php

declare(strict_types=1);

namespace App\Services\Reports;

/**
 * How much of the revenue of the margin report has a known cost: the share the margin is actually calculated on (CD-04).
 */
final class CostCoverage
{
    private const int BASIS_POINTS = 10000;

    /**
     * @param  list<array{revenue_minor: int, cost_minor: int|null, estimated: bool}>  $lines
     * @return int|null basis points, rounded half up; null without any revenue
     */
    public static function of(array $lines): ?int
    {
        $all = 0;
        $known = 0;

        foreach ($lines as $line) {
            $all += $line['revenue_minor'];
            $known += $line['cost_minor'] !== null && ! $line['estimated'] ? $line['revenue_minor'] : 0;
        }

        return $all <= 0 ? null : intdiv($known * self::BASIS_POINTS * 2 + $all, 2 * $all);
    }
}
