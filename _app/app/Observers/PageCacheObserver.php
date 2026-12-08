<?php

declare(strict_types=1);

namespace App\Observers;

use App\Services\Cache\CacheVersions;
use Illuminate\Database\Eloquent\Model;

/**
 * Any change to something a stored guest page shows (page, post, legal text, banner, SEO data, redirect, media…) bumps the "page"
 * version, which orphans every stored guest page (ONB-08, ONB-09, caching-performance.md section 5).
 */
final readonly class PageCacheObserver
{
    public function __construct(private CacheVersions $versions) {}

    public function saved(Model $model): void
    {
        // A save that wrote nothing changes nothing a page shows.
        if (! $model->wasRecentlyCreated && ! $model->wasChanged()) {
            return;
        }

        $this->versions->bumpAfterCommit(CacheVersions::PAGE);
    }

    public function deleted(Model $model): void
    {
        $this->versions->bumpAfterCommit(CacheVersions::PAGE);
    }
}
