<?php

declare(strict_types=1);

namespace App\Services\Offers;

use App\Enums\PromotionKind;
use App\Models\Offer;
use App\Models\Promotion;
use App\Services\Promotions\PromotionRowKeys;
use App\Services\Promotions\PromotionTitles;
use Illuminate\Support\Facades\DB;

/**
 * Keeps the automatic promotion behind an offer's own discount in step with the offer (KMP-43): one percent promotion per offer,
 * aimed at the offered product, in the offer's window, zone and customer group, switched on and off with the offer. Removing the discount pauses the
 * promotion instead of deleting it, so past redemptions keep their record.
 */
final readonly class OfferPromotionSync
{
    public function __construct(private PromotionTitles $titles) {}

    public function sync(Offer $offer, string $title): void
    {
        $promotion = Promotion::query()->where('offer_id', $offer->id)->first();

        if ($offer->discount_bp === null) {
            $promotion?->update(['status' => 'paused']);

            return;
        }

        $attributes = [
            'kind' => PromotionKind::Automatic->value, 'discount_type' => 'percent', 'discount_bp' => $offer->discount_bp, 'is_combinable' => false,
            // An offer names the one product it discounts, so it reaches that line even when the product is a service (KMP-43, KMP-44).
            'includes_services' => true, 'title' => $title, 'starts_at' => $offer->starts_at, 'ends_at' => $offer->ends_at, 'status' => $offer->is_active ? 'active' : 'paused',
        ];

        if ($promotion instanceof Promotion) {
            $promotion->update($attributes);
        } else {
            $promotion = new Promotion($attributes);
            $promotion->setAttribute('offer_id', $offer->id);
            $promotion->save();
        }

        $this->titles->copyFromOffer($offer->id, $promotion->id);

        DB::table('promotion_targets')->where('promotion_id', $promotion->id)->delete();
        DB::table('promotion_targets')->insert(PromotionRowKeys::target(['promotion_id' => $promotion->id, 'target_kind' => 'product', 'product_id' => $offer->offer_product_id]));

        DB::table('promotion_eligibilities')->where('promotion_id', $promotion->id)->delete();

        if ($offer->zone_id !== null) {
            DB::table('promotion_eligibilities')->insert(PromotionRowKeys::eligibility(['promotion_id' => $promotion->id, 'eligibility_kind' => 'zone', 'zone_id' => $offer->zone_id]));
        }

        if ($offer->customer_group_id !== null) {
            DB::table('promotion_eligibilities')->insert(PromotionRowKeys::eligibility(['promotion_id' => $promotion->id, 'eligibility_kind' => 'customer_group', 'customer_group_id' => $offer->customer_group_id]));
        }
    }
}
