<?php

declare(strict_types=1);

namespace App\Listeners\Seo;

use App\Events\Seo\SeoMetadataChanged;
use App\Services\Cache\CacheVersions;
use App\Services\Catalog\Listing\ListingCatalog;
use App\Services\Merchant\MerchantFeeds;
use App\Services\Seo\IndexNow;

/**
 * After an SEO change nothing keeps old data: guest pages, listings, sitemaps, mirrors and llms files are orphaned (the large
 * ones are rebuilt by the queued `seo:warm` run) and, in production, IndexNow hears about the address (SEO-41, SR-21).
 */
final readonly class RefreshSeoOutputs
{
    private const array GROUPS = [CacheVersions::PAGE, CacheVersions::SITEMAP, CacheVersions::MD, CacheVersions::LLMS, ListingCatalog::CACHE_GROUP];

    public function __construct(private CacheVersions $versions, private IndexNow $indexNow, private MerchantFeeds $feeds) {}

    public function handle(SeoMetadataChanged $event): void
    {
        foreach (self::GROUPS as $group) {
            $this->versions->bump($group);
        }

        $this->indexNow->queueSeoTarget($event->row);

        // A product switched to or from `noindex` leaves or joins the feeds (GMC-02).
        if ($event->row->product_id !== null) {
            $this->feeds->queue();
        }
    }
}
