<?php

declare(strict_types=1);

namespace App\Services\Pricing;

/**
 * What the staff member saw before confirming a bulk price change: its fingerprint, its size and its largest move.
 */
final class BulkPricePreview
{
    /**
     * Changes with the selection, the change asked for or any price it was worked out from.
     *
     * @param  array<int, mixed>  $input
     * @param  list<array{type: string, id: int, old: int, new: int}>  $rows
     */
    public static function fingerprint(array $input, array $rows): string
    {
        return hash('sha256', json_encode([$input, array_map(static fn (array $row): array => [$row['type'], $row['id'], $row['old'], $row['new']], $rows)], JSON_THROW_ON_ERROR));
    }

    /**
     * Whether any price moves by more than the configured share of its old value.
     *
     * @param  list<array{old: int, new: int}>  $rows
     */
    public static function hasLargeChange(array $rows): bool
    {
        $limit = config()->integer('pricing.bulk_confirm_change_bp');

        return array_any($rows, static fn (array $row): bool => $row['old'] !== 0 && abs($row['new'] - $row['old']) * 10000 > abs($row['old']) * $limit);
    }

    /**
     * @param  list<array{old: int, new: int}>  $rows
     */
    public static function largestDifference(array $rows): int
    {
        return array_reduce($rows, static fn (int $largest, array $row): int => abs($row['new'] - $row['old']) > abs($largest) ? $row['new'] - $row['old'] : $largest, 0);
    }
}
