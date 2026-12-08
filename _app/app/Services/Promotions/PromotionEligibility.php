<?php

declare(strict_types=1);

namespace App\Services\Promotions;

use App\Data\Promotions\EligibilityContext;
use App\Services\Segments\SegmentEvaluator;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * Who may use a promotion. No row means everyone; rows of one kind are alternatives (OR) and every kind present must be met (AND).
 * Without a known buyer context a promotion that names an audience does not apply (it fails closed). Segment membership is
 * evaluated live, so a segment that changed since the last recompute cannot let an order through (KMP-18).
 */
final readonly class PromotionEligibility
{
    public function __construct(private SegmentEvaluator $segments) {}

    /**
     * @param  bool  $membersOnly  the promotion is for signed-in customers only, whatever their group
     */
    public function allows(int $promotionId, ?EligibilityContext $context, bool $membersOnly = false): bool
    {
        if ($membersOnly && $context?->userId === null) {
            return false;
        }

        $rows = DB::table('promotion_eligibilities')->where('promotion_id', $promotionId)->get();

        if ($rows->isEmpty()) {
            return true;
        }

        if (! $context instanceof EligibilityContext) {
            return false;
        }

        foreach ($rows->groupBy('eligibility_kind') as $kind => $alternatives) {
            if (! $alternatives->contains(fn (stdClass $row): bool => $this->matches((string) $kind, $row, $context))) {
                return false;
            }
        }

        return true;
    }

    private function matches(string $kind, stdClass $row, EligibilityContext $context): bool
    {
        return match ($kind) {
            'zone' => (int) $row->zone_id === $context->zoneId,
            'customer_group' => $context->customerGroupId !== null && (int) $row->customer_group_id === $context->customerGroupId,
            'user' => $context->userId !== null && (int) $row->user_id === $context->userId,
            'channel' => in_array((string) $row->channel_key, $context->channels, true),
            'segment' => $this->segments->matches((int) $row->segment_id, $context->userId, $context->buyerKeys),
            default => false,
        };
    }
}
