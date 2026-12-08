<?php

declare(strict_types=1);

namespace App\Services\Shipping;

use Illuminate\Support\Facades\DB;

/**
 * Looks up a carrier's price for a value. Tiers are open below and closed above: from < value <= to (KRG-15, SKR-03).
 * A value outside every tier gets no price, so the carrier is not offered.
 */
final readonly class RateTable
{
    /**
     * The basis a carrier prices a zone and currency with (KRG-15): chargeable desi when it has such tiers, else weight
     * tiers, else its fixed price; null without any row.
     */
    public function basisOf(int $carrierId, int $zoneId, string $currencyCode): ?string
    {
        $present = DB::table('shipping_rates')->where('carrier_id', $carrierId)->where('zone_id', $zoneId)->where('currency_code', $currencyCode)->distinct()->pluck('basis')->all();

        return array_find(['chargeable_desi', 'weight', 'fixed'], static fn (string $basis): bool => in_array($basis, $present, true));
    }

    public function amountMinor(int $carrierId, int $zoneId, string $currencyCode, string $basis, int $valueMilli): ?int
    {
        $query = DB::table('shipping_rates')->where('carrier_id', $carrierId)->where('zone_id', $zoneId)->where('currency_code', $currencyCode)->where('basis', $basis);

        if ($basis !== 'fixed') {
            $query->where('range_from_milli', '<', $valueMilli)->where('range_to_milli', '>=', $valueMilli);
        }

        $amount = $query->orderBy('range_to_milli')->value('amount_minor');

        return $amount === null ? null : (int) $amount;
    }
}
