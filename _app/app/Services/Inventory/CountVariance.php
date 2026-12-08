<?php

declare(strict_types=1);

namespace App\Services\Inventory;

use App\Settings\InventorySettings;

/**
 * Whether a counted difference is large enough to need a second person (AX-03, ADR 0321): its share of the booked quantity is
 * above `inventory.count_variance_threshold_basis_points`. Stock the books do not hold at all is always large.
 */
final readonly class CountVariance
{
    private const int WHOLE = 10_000;

    public function __construct(private InventorySettings $settings) {}

    public function isLarge(int $expected, int $difference): bool
    {
        $threshold = $this->settings->count_variance_threshold_basis_points;

        if ($threshold === null || $difference === 0) {
            return false;
        }

        // Whole numbers on both sides; the booked quantity is bounded by inventory.max_quantity, so the products stay in range.
        return $expected <= 0 || abs($difference) * self::WHOLE > $threshold * $expected;
    }
}
