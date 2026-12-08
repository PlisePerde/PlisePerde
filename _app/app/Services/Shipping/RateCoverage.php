<?php

declare(strict_types=1);

namespace App\Services\Shipping;

use Illuminate\Support\Facades\DB;

/**
 * Where a carrier's tiers leave a value without a price (DH-01): a tier table not starting at zero, holes between tiers and
 * the largest value covered. Only the basis the quote really uses is judged.
 */
final readonly class RateCoverage
{
    public function __construct(private RateTable $rates) {}

    /**
     * @return list<array{zone: string, currency: string, basis: string, gaps: list<array{0: int, 1: int}>, up_to: int}> values in thousandths
     */
    public function of(int $carrierId): array
    {
        $combinations = DB::table('shipping_rates as r')->join('zones as z', 'z.id', '=', 'r.zone_id')->where('r.carrier_id', $carrierId)
            ->distinct()->orderBy('z.code_key')->get(['r.zone_id', 'r.currency_code', 'z.code_key']);
        $coverage = [];

        foreach ($combinations as $combination) {
            $basis = $this->rates->basisOf($carrierId, (int) $combination->zone_id, (string) $combination->currency_code);

            if ($basis === null || $basis === 'fixed') {
                continue;
            }

            $gaps = [];
            $covered = 0;
            $tiers = DB::table('shipping_rates')->where('carrier_id', $carrierId)->where('zone_id', $combination->zone_id)->where('currency_code', $combination->currency_code)->where('basis', $basis)
                ->orderBy('range_from_milli')->get(['range_from_milli', 'range_to_milli']);

            foreach ($tiers as $tier) {
                if ((int) $tier->range_from_milli > $covered) {
                    $gaps[] = [$covered, (int) $tier->range_from_milli];
                }

                $covered = max($covered, (int) $tier->range_to_milli);
            }

            $coverage[] = ['zone' => (string) $combination->code_key, 'currency' => (string) $combination->currency_code, 'basis' => $basis, 'gaps' => $gaps, 'up_to' => $covered];
        }

        return $coverage;
    }

    /**
     * @return list<string> one sentence per zone, the holes named
     */
    public function sentences(int $carrierId): array
    {
        return array_map(static function (array $row): string {
            $unit = (string) __('order_ops.rates.units.'.$row['basis']);
            $holes = implode(', ', array_map(static fn (array $gap): string => RateTierForm::fromMilli($gap[0]).'–'.RateTierForm::fromMilli($gap[1]).' '.$unit, $row['gaps']));

            return (string) __($row['gaps'] === [] ? 'order_ops.rates.covered' : 'order_ops.rates.gap', ['zone' => $row['zone'].' ('.$row['currency'].')', 'holes' => $holes, 'up_to' => RateTierForm::fromMilli($row['up_to']).' '.$unit]);
        }, $this->of($carrierId));
    }

    public function hasGaps(int $carrierId): bool
    {
        return array_any($this->of($carrierId), static fn (array $row): bool => $row['gaps'] !== []);
    }
}
