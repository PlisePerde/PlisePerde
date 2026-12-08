<?php

declare(strict_types=1);

namespace App\Services\Offers;

use App\Services\Localization\ShopClock;
use Illuminate\Support\Facades\DB;

/**
 * The one writer of `offer_daily_stats`: one aggregated row per offer, day and currency, raised with an atomic increment
 * (no raw event rows are kept).
 */
final readonly class OfferDailyStats
{
    public function __construct(private ShopClock $clock) {}

    /**
     * @param  array<string, int>  $increments  column => amount (impressions, add_to_carts, orders, revenue_minor)
     */
    public function raise(int $offerId, string $currencyCode, array $increments): void
    {
        // The shop's day: a night-time event belongs to the day the staff read the report by.
        $where = ['offer_id' => $offerId, 'stat_date' => $this->clock->today(), 'currency_code' => $currencyCode];
        DB::table('offer_daily_stats')->insertOrIgnore($where);

        DB::table('offer_daily_stats')->where($where)->incrementEach($increments);
    }
}
