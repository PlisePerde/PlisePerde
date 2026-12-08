<?php

declare(strict_types=1);

namespace App\Services\Store\Shopping;

/**
 * The five star rows of a review summary: how many reviews gave each star and what share of all reviews that is.
 * Stars outside 1 to 5 are ignored and a missing star counts as none, so a partial count still draws five rows.
 */
final readonly class RatingDistribution
{
    private const int HIGHEST_STAR = 5;

    private const int FULL_PERCENT = 100;

    /**
     * @param  array<int, int>  $counts  star => number of reviews
     * @return array{total: int, rows: list<array{stars: int, count: int, percent: int}>}
     */
    public function rows(array $counts): array
    {
        $total = 0;

        for ($stars = 1; $stars <= self::HIGHEST_STAR; $stars++) {
            $total += max(0, $counts[$stars] ?? 0);
        }

        $rows = [];

        for ($stars = self::HIGHEST_STAR; $stars >= 1; $stars--) {
            $count = max(0, $counts[$stars] ?? 0);
            $rows[] = ['stars' => $stars, 'count' => $count, 'percent' => $total === 0 ? 0 : (int) round($count * self::FULL_PERCENT / $total)];
        }

        return ['total' => $total, 'rows' => $rows];
    }
}
