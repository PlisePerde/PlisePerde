<?php

declare(strict_types=1);

namespace App\Services\Pricing;

use InvalidArgumentException;

/**
 * Lossless distribution of an integer amount (minor units). The parts always sum to the total.
 */
final class Allocation
{
    /**
     * Splits evenly; the remainder goes to the first parts one unit each (1000 / 3 => 334, 333, 333).
     *
     * @return list<int>
     */
    public static function split(int $total, int $parts): array
    {
        if ($parts < 1) {
            throw new InvalidArgumentException('Parts must be at least 1.');
        }

        return self::byRatios($total, array_fill(0, $parts, 1));
    }

    /**
     * Largest-remainder distribution by integer weights; ties go to the earlier part.
     *
     * @param  list<int>  $ratios  Non-negative weights with a positive sum.
     * @return list<int>
     */
    public static function byRatios(int $total, array $ratios): array
    {
        $sum = array_sum($ratios);

        if ($ratios === [] || $sum < 1 || min($ratios) < 0) {
            throw new InvalidArgumentException('Ratios must be non-negative with a positive sum.');
        }

        $sign = $total < 0 ? -1 : 1;
        $magnitude = (string) abs($total);
        $shares = [];
        $remainders = [];

        foreach ($ratios as $index => $ratio) {
            $product = bcmul($magnitude, (string) $ratio);
            $shares[$index] = (int) bcdiv($product, (string) $sum, 0);
            $remainders[$index] = (int) bcmod($product, (string) $sum);
        }

        $leftover = (int) $magnitude - array_sum($shares);
        $order = array_keys($remainders);
        usort($order, static fn (int $a, int $b): int => [$remainders[$b], $a] <=> [$remainders[$a], $b]);

        foreach (array_slice($order, 0, $leftover) as $index) {
            $shares[$index]++;
        }

        return array_values(array_map(static fn (int $share): int => $share * $sign, $shares));
    }
}
