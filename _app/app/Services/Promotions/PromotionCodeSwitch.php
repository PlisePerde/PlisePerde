<?php

declare(strict_types=1);

namespace App\Services\Promotions;

use App\Models\Promotion;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * Turns single codes of a coupon off or on, with the reason on record; the coupon and its other codes stay as they are.
 */
final readonly class PromotionCodeSwitch
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * @param  list<int>  $codeIds  codes of other coupons are left alone
     * @return int codes that changed
     */
    public function set(Promotion $promotion, array $codeIds, bool $active, string $reason, User $actor): int
    {
        return DB::transaction(function () use ($promotion, $codeIds, $active, $reason, $actor): int {
            $codes = DB::table('promotion_codes')->where('promotion_id', $promotion->id)->whereIn('id', $codeIds)->where('is_active', ! $active)->lockForUpdate()->pluck('code_key', 'id');

            if ($codes->isEmpty()) {
                return 0;
            }

            DB::table('promotion_codes')->whereIn('id', $codes->keys()->all())->update(['is_active' => $active]);
            $this->audit->record('promotion', 'code_state_changed', 'Coupon codes switched', ['promotion' => $promotion->public_id, 'active' => $active, 'codes' => $codes->count(), 'reason' => trim($reason)], $promotion, $actor);

            return $codes->count();
        });
    }
}
