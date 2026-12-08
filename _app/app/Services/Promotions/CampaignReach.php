<?php

declare(strict_types=1);

namespace App\Services\Promotions;

use App\Enums\PromotionKind;
use App\Enums\PromotionStatus;
use App\Enums\PublicationStatus;
use App\Models\Promotion;
use Illuminate\Support\Facades\DB;

/**
 * What a campaign meets: the other automatic campaigns running in its window and the products on sale it reaches (BE-02).
 */
final readonly class CampaignReach
{
    private const int CHUNK = 500;

    public function __construct(private PromotionTargeting $targeting, private ProductCategoryIds $categories) {}

    /**
     * @return list<string> titles of the other active campaigns whose dates touch this one's
     */
    public function overlapping(Promotion $promotion): array
    {
        $from = $promotion->starts_at?->toDateTimeString();
        $until = $promotion->ends_at?->toDateTimeString();

        return array_values(Promotion::query()->where('kind', PromotionKind::Automatic->value)->whereNull('offer_id')->where('status', PromotionStatus::Active->value)->whereKeyNot($promotion->id)
            ->when($from !== null, static fn ($query) => $query->where(static fn ($ends) => $ends->whereNull('ends_at')->orWhere('ends_at', '>', $from)))
            ->when($until !== null, static fn ($query) => $query->where(static fn ($starts) => $starts->whereNull('starts_at')->orWhere('starts_at', '<', $until)))
            ->orderBy('id')->get()->map(static fn (Promotion $other): string => (string) ($other->title ?? '#'.$other->id))->all());
    }

    public function productCount(Promotion $promotion): int
    {
        $products = DB::table('products')->where('status', PublicationStatus::Published->value)->whereNull('archived_at');

        if (! $this->targeting->hasTargets($promotion->id)) {
            return $products->count();
        }

        $count = 0;

        foreach ($products->orderBy('id')->pluck('id')->chunk(self::CHUNK) as $ids) {
            foreach ($ids as $id) {
                $count += $this->targeting->appliesToProduct($promotion->id, (int) $id, $this->categories->of((int) $id)) ? 1 : 0;
            }
        }

        return $count;
    }
}
