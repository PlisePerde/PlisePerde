<?php

declare(strict_types=1);

namespace App\Services\Promotions;

use App\Services\Cache\CacheVersions;
use App\Services\Catalog\Listing\ListingCatalog;
use App\Services\Merchant\MerchantFeeds;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * A promotion's start or end moves no row, so the cached category listings and pages that show its sale price would keep the old
 * price until something else changed (KMP-52). This finds every window edge crossed since the last check and, when there is one,
 * orphans the listing and page caches by bumping their versions. A promotion that started, ended or was edited since the last
 * check also brings the price history in step, so its campaign price counts towards the thirty day lowest price (DBS-03-0174).
 */
final readonly class PromotionWindowWatcher
{
    public const string CHECKED_AT_KEY = 'promotions:window-checked-at';

    private const array CACHE_GROUPS = [ListingCatalog::CACHE_GROUP, CacheVersions::PAGE];

    public function __construct(private CacheVersions $versions, private PromotionPriceHistory $history) {}

    /**
     * @return int how many promotions started or ended since the previous check (0 on the very first check, which only sets the mark)
     */
    public function refresh(): int
    {
        $now = now();
        $previous = Cache::get(self::CHECKED_AT_KEY);
        Cache::forever(self::CHECKED_AT_KEY, $now->toIso8601String());

        if (! is_string($previous)) {
            return 0;
        }

        $since = Carbon::parse($previous);
        $crossed = DB::table('promotions')->where('status', 'active')->where(static function ($query) use ($since, $now): void {
            $query->whereBetween('starts_at', [$since, $now])->orWhereBetween('ends_at', [$since, $now]);
        })->count();

        $edited = DB::table('promotions')->whereBetween('updated_at', [$since, $now])->exists();

        if ($crossed > 0 || $edited) {
            $this->history->sync();
        }

        if ($crossed > 0) {
            foreach (self::CACHE_GROUPS as $group) {
                $this->versions->bump($group);
            }

            // A campaign that starts or ends changes feed prices in the same run (KMP-46, §3.2).
            app(MerchantFeeds::class)->queue(0);
        }

        return $crossed;
    }
}
