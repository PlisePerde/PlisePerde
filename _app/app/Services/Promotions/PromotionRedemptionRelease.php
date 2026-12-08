<?php

declare(strict_types=1);

namespace App\Services\Promotions;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Gives back the campaign and coupon uses of an order that closed without a payment (KMP-17, SMK-04). Each use is claimed
 * back by a conditional update of its own row, so a repeated call never lowers a counter twice.
 */
final class PromotionRedemptionRelease
{
    /**
     * Call inside the transaction that cancels the order.
     */
    public function forOrder(int $orderId, CarbonInterface $at): void
    {
        $open = DB::table('promotion_redemptions')->where('order_id', $orderId)->whereNull('released_at')->orderBy('id')->get(['id', 'promotion_id', 'promotion_code_id']);

        foreach ($open as $redemption) {
            if (DB::table('promotion_redemptions')->where('id', $redemption->id)->whereNull('released_at')->update(['released_at' => $at]) !== 1) {
                continue;
            }

            // The code counter before the promotion counter, as when they were claimed (DBA-17).
            if ($redemption->promotion_code_id !== null) {
                DB::table('promotion_codes')->where('id', $redemption->promotion_code_id)->where('usage_count', '>', 0)->decrement('usage_count');
            }

            DB::table('promotions')->where('id', $redemption->promotion_id)->where('usage_count', '>', 0)->decrement('usage_count', 1, ['updated_at' => $at]);
        }
    }
}
