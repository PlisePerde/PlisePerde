<?php

declare(strict_types=1);

namespace App\Services\Reviews;

use App\Services\Cache\CacheVersions;
use App\Services\Catalog\Listing\ListingCatalog;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * The caches a published review or answer is shown from (YRM-24): the product's rating summary, the category listing
 * snapshots (card rating) and the guest page cache. Every write that changes what the public sees calls one of these after
 * its transaction commits.
 */
final readonly class ReviewCache
{
    public function __construct(private CacheVersions $versions) {}

    public const string STORE_SUMMARY_KEY = 'store-review-summary';

    public const string STORE_MARKUP_SUMMARY_KEY = 'store-review-markup-summary';

    public static function summaryKey(int $productId): string
    {
        return 'review-summary:'.$productId;
    }

    public function productChanged(int $productId): void
    {
        DB::afterCommit(function () use ($productId): void {
            Cache::forget(self::summaryKey($productId));
            $this->versions->bump(ListingCatalog::CACHE_GROUP);
            $this->versions->bump(CacheVersions::PAGE);
        });
    }

    /**
     * Store reviews and published answers appear on pages only.
     */
    public function pagesChanged(): void
    {
        DB::afterCommit(function (): void {
            Cache::forget(self::STORE_SUMMARY_KEY);
            Cache::forget(self::STORE_MARKUP_SUMMARY_KEY);
            $this->versions->bump(CacheVersions::PAGE);
        });
    }
}
