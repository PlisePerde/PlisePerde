<?php

declare(strict_types=1);

namespace App\Observers;

use App\Services\Cache\CacheVersions;
use App\Services\Catalog\Listing\ListingCatalog;
use Illuminate\Database\Eloquent\Model;

/**
 * Any change to a record a category listing shows (product, category, option, review, stock, rate…) orphans the cached
 * listing snapshots by bumping their version (T-2.13.03.b). The next visitor rebuilds one snapshot per category.
 */
final readonly class ListingCacheObserver
{
    public function __construct(private CacheVersions $versions) {}

    public function saved(Model $model): void
    {
        // A save that wrote nothing (the same values again) changes nothing a listing shows, so the snapshots stay.
        if (! $model->wasRecentlyCreated && ! $model->wasChanged()) {
            return;
        }

        $this->versions->bumpAfterCommit(ListingCatalog::CACHE_GROUP);
    }

    public function deleted(Model $model): void
    {
        $this->versions->bumpAfterCommit(ListingCatalog::CACHE_GROUP);
    }
}
