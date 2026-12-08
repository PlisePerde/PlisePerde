<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Services\Localization\ShopClock;
use Illuminate\Support\Facades\DB;

/**
 * Counts how often a banner button was pressed per shop day and reads the totals back for the panel (BQ-04). A count only;
 * the visitor is never recorded.
 */
final readonly class BannerClicks
{
    public function __construct(private ShopClock $clock) {}

    public function record(string $bannerPublicId): void
    {
        $bannerId = DB::table('banners')->where('public_id', $bannerPublicId)->value('id');

        if ($bannerId === null) {
            return;
        }

        $day = ['banner_id' => (int) $bannerId, 'clicked_on' => $this->clock->today()];
        DB::table('banner_daily_clicks')->insertOrIgnore($day + ['clicks' => 0]);
        DB::table('banner_daily_clicks')->where($day)->increment('clicks');
    }

    /**
     * Presses of the last `$days` shop days, today included.
     */
    public function lastDays(int $bannerId, int $days): int
    {
        $from = $this->clock->now()->startOfDay()->subDays($days - 1)->toDateString();

        return (int) DB::table('banner_daily_clicks')->where('banner_id', $bannerId)->where('clicked_on', '>=', $from)->sum('clicks');
    }
}
