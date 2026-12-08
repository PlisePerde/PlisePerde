<?php

declare(strict_types=1);

namespace App\Services\Promotions;

use Illuminate\Support\Facades\DB;

/**
 * How often one buyer has already used a promotion (KMP-16): redemptions under their customer key, plus those of any order placed
 * with the same e-mail or phone (`order_buyer_keys`, one-way keys), so a guest cannot start over with a new address or number. A use
 * given back with an unpaid order does not count (KMP-17).
 */
final readonly class PromotionUsage
{
    /**
     * @param  list<string>  $buyerKeys
     */
    public function usesOf(int $promotionId, string $customerKey, array $buyerKeys = []): int
    {
        return DB::table('promotion_redemptions')->where('promotion_id', $promotionId)->whereNull('released_at')
            ->where(static function ($query) use ($customerKey, $buyerKeys): void {
                $query->where('customer_key', $customerKey);

                if ($buyerKeys !== []) {
                    $query->orWhereIn('order_id', DB::table('order_buyer_keys')->whereIn('key_hash', $buyerKeys)->select('order_id'));
                }
            })
            ->count();
    }
}
