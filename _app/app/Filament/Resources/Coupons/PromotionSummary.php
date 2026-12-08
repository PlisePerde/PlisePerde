<?php

declare(strict_types=1);

namespace App\Filament\Resources\Coupons;

use App\Models\Promotion;

/**
 * The one-line description of a campaign in its list: which lines it reaches and whether it combines.
 */
final class PromotionSummary
{
    public static function of(Promotion $promotion): string
    {
        $parts = [__($promotion->targets()->exists() ? 'campaigns.summary.targeted' : 'campaigns.summary.all_products')];

        if ($promotion->eligibilities()->exists() || $promotion->members_only) {
            $parts[] = __('campaigns.summary.audience');
        }

        if ($promotion->is_combinable) {
            $parts[] = __('campaigns.summary.combinable');
        }

        return implode(' · ', array_map(strval(...), $parts));
    }
}
