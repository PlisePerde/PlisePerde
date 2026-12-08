<?php

declare(strict_types=1);

namespace App\Services\Inventory;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Opening, in, out and closing on-hand quantity of one material between two moments, from the ledger alone (AY-03).
 */
final class MaterialBalance
{
    /**
     * @return array{opening: int, in: int, out: int, closing: int}
     */
    public function between(int $materialId, ?CarbonImmutable $from, ?CarbonImmutable $before): array
    {
        $ledger = static fn () => DB::table('inventory_movements')->where('material_id', $materialId);
        $opening = $from instanceof CarbonImmutable ? (int) $ledger()->where('occurred_at', '<', $from)->sum('delta_on_hand') : 0;
        $range = static fn () => $ledger()->when($from instanceof CarbonImmutable, static fn ($query) => $query->where('occurred_at', '>=', $from))->when($before instanceof CarbonImmutable, static fn ($query) => $query->where('occurred_at', '<', $before));
        $in = (int) $range()->where('delta_on_hand', '>', 0)->sum('delta_on_hand');
        $out = (int) $range()->where('delta_on_hand', '<', 0)->sum('delta_on_hand');

        return ['opening' => $opening, 'in' => $in, 'out' => $out, 'closing' => $opening + $in + $out];
    }
}
