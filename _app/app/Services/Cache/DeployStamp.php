<?php

declare(strict_types=1);

namespace App\Services\Cache;

/**
 * A deploy can change Blade templates and the shape of cached objects, so the built asset manifest's time and the release file that
 * the release build writes (the source revision) are part of every cache key that holds rendered pages or serialised value objects.
 * Without the release file a deploy that leaves the built assets alone would keep serving the old HTML for a day.
 */
final class DeployStamp
{
    public static function current(): int
    {
        $manifest = public_path('build/manifest.json');
        $release = base_path('release');

        $built = is_file($manifest) ? (int) filemtime($manifest) : 0;

        return is_file($release) ? crc32($built.':'.trim((string) file_get_contents($release))) : $built;
    }
}
