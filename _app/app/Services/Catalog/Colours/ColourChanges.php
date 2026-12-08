<?php

declare(strict_types=1);

namespace App\Services\Catalog\Colours;

use App\Services\Cache\CacheVersions;
use App\Services\Catalog\Listing\ListingCatalog;
use App\Services\Merchant\MerchantFeeds;

/**
 * What a change of colours reaches: category listings, stored guest pages and the Merchant feed files (ADR-0753).
 */
final readonly class ColourChanges
{
    public function __construct(private CacheVersions $versions, private MerchantFeeds $feeds) {}

    public function published(): void
    {
        $this->versions->bump(ListingCatalog::CACHE_GROUP);
        $this->versions->bumpAfterCommit(CacheVersions::PAGE);
        $this->feeds->queue();
    }
}
