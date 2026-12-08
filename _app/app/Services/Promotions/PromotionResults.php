<?php

declare(strict_types=1);

namespace App\Services\Promotions;

use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * What a coupon or campaign did: the orders it was used on and what it took off. A released use (cancelled or returned
 * order) is listed but not counted.
 */
final class PromotionResults
{
    private const int ROWS = 50;

    /**
     * @return array{uses: int, discounts: array<string, int>} the standing uses and their discount per order currency
     */
    public function totals(int $promotionId): array
    {
        $rows = DB::table('promotion_redemptions as r')->join('orders as o', 'o.id', '=', 'r.order_id')->where('r.promotion_id', $promotionId)->whereNull('r.released_at')
            ->groupBy('o.currency_code')->selectRaw('o.currency_code, count(*) as uses, sum(r.discount_minor) as total')->get();
        $discounts = [];

        foreach ($rows as $row) {
            $discounts[(string) $row->currency_code] = (int) $row->total;
        }

        return ['uses' => (int) $rows->sum('uses'), 'discounts' => $discounts];
    }

    /**
     * @return list<stdClass> the latest uses, standing and released
     */
    public function latest(int $promotionId): array
    {
        return array_values(DB::table('promotion_redemptions as r')->join('orders as o', 'o.id', '=', 'r.order_id')->leftJoin('promotion_codes as c', 'c.id', '=', 'r.promotion_code_id')
            ->where('r.promotion_id', $promotionId)->orderByDesc('r.id')->limit(self::ROWS)
            ->get(['o.public_id', 'o.order_number', 'o.currency_code', 'c.code_key', 'r.discount_minor', 'r.created_at', 'r.released_at'])->all());
    }
}
