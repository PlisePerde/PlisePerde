<?php

declare(strict_types=1);

namespace App\Services\Cache\PageCache;

use App\Services\Cache\CacheVersions;
use App\Services\Cache\DeployStamp;
use App\Services\Cache\FailSoftCache;

/**
 * Whether the guest pages need warming now: their cache versions or the release changed since the last run began, or that run is too
 * old. A gap between two runs keeps a busy hour of orders from warming the shop without a pause (config/page_cache.php).
 */
final readonly class WarmUpDue
{
    private const string KEY = 'page-cache:last-warm-up';

    private const int KEPT_SECONDS = 604800;

    public function __construct(private CacheVersions $versions, private FailSoftCache $cache) {}

    public function isDue(): bool
    {
        $last = $this->cache->get(self::KEY);

        if (! is_array($last) || ! is_string($last['stamp'] ?? null) || ! is_int($last['at'] ?? null)) {
            return true;
        }

        $minutes = intdiv(now()->getTimestamp() - $last['at'], 60);

        return $minutes >= config()->integer('page_cache.warm_full_minutes')
            || ($minutes >= config()->integer('page_cache.warm_gap_minutes') && $last['stamp'] !== $this->stamp());
    }

    public function begin(): void
    {
        $this->cache->put(self::KEY, ['stamp' => $this->stamp(), 'at' => now()->getTimestamp()], self::KEPT_SECONDS);
    }

    private function stamp(): string
    {
        $groups = array_values(array_map(strval(...), config()->array('page_cache.version_groups')));

        return implode('.', $this->versions->currentMany($groups)).':'.DeployStamp::current();
    }
}
