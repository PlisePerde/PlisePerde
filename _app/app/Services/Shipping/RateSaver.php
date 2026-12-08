<?php

declare(strict_types=1);

namespace App\Services\Shipping;

use App\Exceptions\Shipping\RateTierException;
use App\Models\ShippingRate;
use Illuminate\Support\Facades\DB;

/**
 * Writes one tier of a carrier. The carrier's row is locked while the overlap check and the write run in one transaction, so two
 * admins adding tiers at the same moment cannot both pass the check and leave overlapping tiers (SKR-03, SKR-04). The write goes
 * through the model, so every price change reaches the audit log.
 */
final readonly class RateSaver
{
    public function __construct(private RateTierGuard $guard) {}

    /**
     * @param  array<string, mixed>  $data  zone_id, currency_code, basis, range_from_milli, range_to_milli, amount_minor
     *
     * @throws RateTierException
     */
    public function save(int $carrierId, array $data, ?ShippingRate $record = null): ShippingRate
    {
        return DB::transaction(function () use ($carrierId, $data, $record): ShippingRate {
            $this->lock($carrierId);

            $this->guard->assertValid(
                $carrierId,
                (int) $data['zone_id'],
                (string) $data['currency_code'],
                (string) $data['basis'],
                $data['range_from_milli'] === null ? null : (int) $data['range_from_milli'],
                $data['range_to_milli'] === null ? null : (int) $data['range_to_milli'],
                $record?->id,
            );

            $rate = $record ?? new ShippingRate;
            $rate->carrier_id = $carrierId;
            $rate->zone_id = (int) $data['zone_id'];
            $rate->currency_code = (string) $data['currency_code'];
            $rate->basis = (string) $data['basis'];
            $rate->range_from_milli = $data['range_from_milli'] === null ? null : (int) $data['range_from_milli'];
            $rate->range_to_milli = $data['range_to_milli'] === null ? null : (int) $data['range_to_milli'];
            $rate->amount_minor = (int) $data['amount_minor'];
            $rate->save();

            return $rate;
        });
    }

    /**
     * Holds the carrier's row until the surrounding transaction ends; the tiers of one carrier are written one at a time.
     */
    public function lock(int $carrierId): void
    {
        DB::table('shipping_carriers')->where('id', $carrierId)->lockForUpdate()->value('id');
    }
}
