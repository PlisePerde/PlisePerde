<?php

declare(strict_types=1);

namespace App\Services\Segments;

use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * Who belongs to a segment and which discounts are limited to it (BJ-01, BJ-03).
 */
final class SegmentUsage
{
    private const int ROWS = 200;

    /**
     * @return list<string> titles of the coupons and campaigns limited to this segment
     */
    public function promotions(int $segmentId): array
    {
        return array_values(DB::table('promotion_eligibilities as e')->join('promotions as p', 'p.id', '=', 'e.promotion_id')->where('e.segment_id', $segmentId)
            ->orderBy('p.id')->distinct()->get(['p.id', 'p.title', 'p.public_id'])->map(static fn (stdClass $row): string => (string) ($row->title ?? $row->public_id))->all());
    }

    /**
     * @return list<stdClass> the first members by name, with the moment each was computed
     */
    public function members(int $segmentId): array
    {
        return array_values(DB::table('segment_members as m')->join('users as u', 'u.id', '=', 'm.user_id')->where('m.segment_id', $segmentId)
            ->orderBy('u.name')->orderBy('u.id')->limit(self::ROWS)->get(['u.id', 'u.name', 'm.computed_at'])->all());
    }

    public function memberCount(int $segmentId): int
    {
        return DB::table('segment_members')->where('segment_id', $segmentId)->count();
    }

    /**
     * Marks the stored list as out of date until the next computation writes it again.
     */
    public function markStale(int $segmentId): void
    {
        DB::table('segments')->where('id', $segmentId)->update(['last_computed_at' => null]);
    }
}
