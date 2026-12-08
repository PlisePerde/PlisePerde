<?php

declare(strict_types=1);

namespace App\Services\Shipping;

use App\Exceptions\Shipping\RateTierException;
use App\Models\ShippingRate;
use Illuminate\Support\Facades\DB;

/**
 * Copies a carrier's tiers from one zone to another that prices in the same currency (DH-04). Every row passes the same
 * overlap guard as a typed one, and one clash refuses the whole copy.
 */
final readonly class RateCopy
{
    public function __construct(private RateTierGuard $guard, private RateSaver $saver) {}

    /**
     * @return int rows copied
     *
     * @throws RateTierException
     */
    public function copy(int $carrierId, int $fromZoneId, int $toZoneId): int
    {
        return DB::transaction(function () use ($carrierId, $fromZoneId, $toZoneId): int {
            $this->saver->lock($carrierId);
            $currency = (string) DB::table('zones')->where('id', $toZoneId)->value('currency_code');
            $rows = DB::table('shipping_rates')->where('carrier_id', $carrierId)->where('zone_id', $fromZoneId)->where('currency_code', $currency)->orderBy('id')->get();

            foreach ($rows as $row) {
                $this->guard->assertValid($carrierId, $toZoneId, $currency, (string) $row->basis, $row->range_from_milli === null ? null : (int) $row->range_from_milli, $row->range_to_milli === null ? null : (int) $row->range_to_milli);
                // Through the model, so every copied price reaches the audit log like a typed one.
                ShippingRate::query()->create(['carrier_id' => $carrierId, 'zone_id' => $toZoneId, 'currency_code' => $currency, 'basis' => $row->basis, 'range_from_milli' => $row->range_from_milli, 'range_to_milli' => $row->range_to_milli, 'amount_minor' => $row->amount_minor]);
            }

            return $rows->count();
        });
    }
}
