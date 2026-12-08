<?php

declare(strict_types=1);

namespace App\Services\Pricing;

use App\Enums\PricingStrategy;
use App\Services\Purchasing\MaterialCosting;
use Illuminate\Support\Facades\DB;

/**
 * AE-02: which new variant prices would not even pay for the variant's own material. The floor is the material's average
 * cost for one square metre (area priced) or one piece (fixed price). Other materials, labour and waste come on top, so a
 * price under this floor is under cost for sure; a price above it is not a promise of profit.
 */
final readonly class BulkPriceCostFloor
{
    private const string TYPE = 'variant';

    private const int SQUARE_MILLIMETRES_PER_SQUARE_METRE = 1_000_000;

    /**
     * @param  list<array{type: string, id: int, new: int}>  $rows
     * @return int how many of the new prices are under the floor
     */
    public function countBelow(array $rows): int
    {
        $ids = array_values(array_map(static fn (array $row): int => $row['id'], array_filter($rows, static fn (array $row): bool => $row['type'] === self::TYPE)));

        if ($ids === []) {
            return 0;
        }

        $costs = [];

        foreach (array_chunk($ids, 500) as $chunk) {
            $found = DB::table('product_variants as v')->join('products as p', 'p.id', '=', 'v.product_id')->join('materials as m', 'm.id', '=', 'v.material_id')
                ->whereIn('v.id', $chunk)->whereNotNull('m.cost_numerator_minor')->get(['v.id', 'p.pricing_strategy', 'm.unit', 'm.cost_numerator_minor']);

            foreach ($found as $variant) {
                $units = match (true) {
                    $variant->pricing_strategy === PricingStrategy::Area->value && $variant->unit === 'mm2' => self::SQUARE_MILLIMETRES_PER_SQUARE_METRE,
                    $variant->pricing_strategy === PricingStrategy::Fixed->value && $variant->unit === 'piece' => 1,
                    default => null,
                };

                if ($units !== null) {
                    $costs[(int) $variant->id] = intdiv((int) $variant->cost_numerator_minor * $units, MaterialCosting::SCALE);
                }
            }
        }

        return count(array_filter($rows, static fn (array $row): bool => $row['type'] === self::TYPE && isset($costs[$row['id']]) && $row['new'] < $costs[$row['id']]));
    }
}
