<?php

declare(strict_types=1);

namespace App\Services\Shipping;

use App\Data\Shipping\Parcel;
use stdClass;

/**
 * The price the rate table gives a carrier for a set of packages (KRG-15): per package for chargeable desi and weight tiers,
 * one amount for a fixed price. The shop's quote and the trial in the panel both ask here, so they cannot differ.
 */
final readonly class RateTablePricing
{
    public const string LIMIT = 'limit';

    public const string NO_RATE = 'no_rate';

    public const string GAP = 'gap';

    public function __construct(private RateTable $rates, private PackageCalculator $packages) {}

    /**
     * @param  list<Parcel>  $parcels
     */
    public function canCarry(stdClass $carrier, array $parcels): bool
    {
        return array_all($parcels, static fn (Parcel $parcel): bool => ($carrier->max_length_mm === null || $parcel->longestSideMm() <= (int) $carrier->max_length_mm)
            && ($carrier->max_weight_g === null || $parcel->weightG <= (int) $carrier->max_weight_g));
    }

    /**
     * @param  stdClass  $carrier  id, desi_divisor (already resolved), rounding, max_length_mm, max_weight_g
     * @param  list<Parcel>  $parcels
     * @return array{amount: int|null, basis: string|null, chargeable_milli: int|null, values: array<int, int>, reason: string|null}
     */
    public function price(stdClass $carrier, int $zoneId, string $currencyCode, int $divisor, array $parcels): array
    {
        $basis = $this->rates->basisOf((int) $carrier->id, $zoneId, $currencyCode);
        $failed = static fn (string $reason): array => ['amount' => null, 'basis' => $basis, 'chargeable_milli' => null, 'values' => [], 'reason' => $reason];

        if (! $this->canCarry($carrier, $parcels)) {
            return $failed(self::LIMIT);
        }

        if ($basis === null) {
            return $failed(self::NO_RATE);
        }

        if ($basis === 'fixed') {
            $amount = $this->rates->amountMinor((int) $carrier->id, $zoneId, $currencyCode, 'fixed', 0);

            return $amount === null ? $failed(self::NO_RATE) : ['amount' => $amount, 'basis' => $basis, 'chargeable_milli' => null, 'values' => [], 'reason' => null];
        }

        $total = 0;
        $values = [];

        foreach ($parcels as $parcel) {
            // Weight tiers are stored in thousandths of a kilogram, which is the gram.
            $value = $basis === 'weight' ? $parcel->weightG : $this->packages->chargeableMilli($parcel, $divisor, (string) $carrier->rounding);
            $values[] = $value;
            $amount = $this->rates->amountMinor((int) $carrier->id, $zoneId, $currencyCode, $basis, $value);

            if ($amount === null) {
                return $failed(self::GAP);
            }

            $total += $amount;
        }

        return ['amount' => $total, 'basis' => $basis, 'chargeable_milli' => $basis === 'chargeable_desi' ? array_sum($values) : null, 'values' => $values, 'reason' => null];
    }
}
