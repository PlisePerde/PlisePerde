<?php

declare(strict_types=1);

namespace App\Listeners\Settings;

use App\Jobs\RegenerateMerchantFeeds;
use App\Services\Settings\SettingsImpactMap;
use App\Services\Social\InstagramFeed;
use Spatie\LaravelSettings\Events\SettingsSaved;

/**
 * The parts of the impact map that a version bump cannot refresh (SET-08): the Merchant feed is a written file, so a change
 * that reaches it queues a rebuild, and the cached Instagram posts are dropped when the integration settings change.
 */
final readonly class RefreshDerivedContentOnSettingsSaved
{
    public function __construct(private SettingsImpactMap $impactMap) {}

    public function handle(SettingsSaved $event): void
    {
        $caches = $this->impactMap->cachesFor($event->settings::group());

        if (in_array('feed', $caches, true)) {
            RegenerateMerchantFeeds::dispatch()->afterCommit();
        }

        if (in_array('instagram', $caches, true)) {
            app(InstagramFeed::class)->forget();
        }
    }
}
