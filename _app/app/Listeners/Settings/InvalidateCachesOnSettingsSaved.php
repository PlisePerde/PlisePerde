<?php

declare(strict_types=1);

namespace App\Listeners\Settings;

use App\Services\Cache\CacheVersions;
use App\Services\Settings\SettingsImpactMap;
use Spatie\LaravelSettings\Events\SettingsSaved;

final readonly class InvalidateCachesOnSettingsSaved
{
    public function __construct(private SettingsImpactMap $impactMap, private CacheVersions $versions) {}

    public function handle(SettingsSaved $event): void
    {
        foreach ($this->impactMap->cachesFor($event->settings::group()) as $cache) {
            $this->versions->bump($cache);
        }
    }
}
