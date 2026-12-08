<?php

declare(strict_types=1);

namespace App\Services\Shipping;

use App\Exceptions\Shipping\RateTierException;
use Illuminate\Support\Facades\DB;

/**
 * Tiers of one carrier, zone, currency and basis never overlap (SKR-03, SKR-04). Tiers are open below and closed above, so
 * (a, b] and (c, d] overlap exactly when a < d and c < b.
 */
final readonly class RateTierGuard
{
    public function assertValid(int $carrierId, int $zoneId, string $currencyCode, string $basis, ?int $fromMilli, ?int $toMilli, ?int $ignoreId = null): void
    {
        $others = DB::table('shipping_rates')->where('carrier_id', $carrierId)->where('zone_id', $zoneId)->where('currency_code', $currencyCode)->where('basis', $basis)
            ->when($ignoreId !== null, static fn ($query) => $query->where('id', '!=', $ignoreId));

        if ($basis === 'fixed') {
            if ($others->exists()) {
                throw RateTierException::fixedExists();
            }

            return;
        }

        if ($fromMilli === null || $toMilli === null || $fromMilli >= $toMilli) {
            throw RateTierException::invalidRange();
        }

        if ($others->where('range_from_milli', '<', $toMilli)->where('range_to_milli', '>', $fromMilli)->exists()) {
            throw RateTierException::overlap();
        }
    }
}
