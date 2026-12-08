<?php

declare(strict_types=1);

namespace App\Observers;

use App\Services\Cache\CacheVersions;

/**
 * A changed redirect orphans the cached resolver rows at once (ADR-0004, "çözücü önbelleği").
 */
final readonly class RedirectObserver
{
    public function __construct(private CacheVersions $versions) {}

    public function saved(): void
    {
        $this->versions->bumpAfterCommit(CacheVersions::REDIRECTS);
    }

    public function deleted(): void
    {
        $this->versions->bumpAfterCommit(CacheVersions::REDIRECTS);
    }
}
