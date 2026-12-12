<?php

declare(strict_types=1);

namespace App\Observers;

use App\Services\Cache\CacheVersions;

/**
 * A changed address orphans the cached resolver entries and sitemap files at once.
 */
final readonly class SlugObserver
{
    public function __construct(private CacheVersions $versions) {}

    public function saved(): void
    {
        $this->bump();
    }

    public function deleted(): void
    {
        $this->bump();
    }

    private function bump(): void
    {
        // Pages, mirrors and llms files print these addresses (home page links to categories and products).
        $this->versions->bumpAfterCommit(CacheVersions::SLUGS, CacheVersions::SITEMAP, CacheVersions::PAGE, CacheVersions::MD, CacheVersions::LLMS);
    }
}
