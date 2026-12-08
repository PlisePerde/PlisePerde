<?php

declare(strict_types=1);

namespace App\Services\Settings\Structured;

use Closure;

/**
 * The opening ranges of one day: no two may share a minute (CL-02).
 */
final class HourRanges
{
    public static function rule(): Closure
    {
        return static fn (): Closure => static function (string $attribute, mixed $value, Closure $fail): void {
            if (self::overlap(array_values(array_filter((array) $value, is_array(...))))) {
                $fail((string) __('settings_rules.overlapping_hours'));
            }
        };
    }

    /**
     * The special days table holds one row per range, so the ranges of one date are the rows that share it.
     */
    public static function ruleByDate(): Closure
    {
        return static fn (): Closure => static function (string $attribute, mixed $value, Closure $fail): void {
            $byDate = [];

            foreach (array_filter((array) $value, is_array(...)) as $row) {
                if (! ($row['closed'] ?? false)) {
                    $byDate[substr((string) ($row['date'] ?? ''), 0, 10)][] = $row;
                }
            }

            if (array_any($byDate, static fn (array $rows): bool => self::overlap($rows))) {
                $fail((string) __('settings_rules.overlapping_hours'));
            }
        };
    }

    /**
     * @param  list<array<array-key, mixed>>  $rows  each with `open` and `close` as HH:MM
     */
    private static function overlap(array $rows): bool
    {
        $ranges = array_map(static fn (array $row): array => [substr((string) ($row['open'] ?? ''), -8, 5), substr((string) ($row['close'] ?? ''), -8, 5)], $rows);
        sort($ranges);

        return array_any(array_keys($ranges), static fn (int $index): bool => $index > 0 && $ranges[$index][0] < $ranges[$index - 1][1]);
    }
}
