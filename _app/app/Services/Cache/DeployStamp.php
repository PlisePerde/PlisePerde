<?php

declare(strict_types=1);

namespace App\Services\Cache;

/**
 * A deploy can change Blade templates and the shape of cached objects, so the built asset manifest's time is part of every cache key
 * that holds rendered pages or serialised value objects.
 */
final class DeployStamp
{
    public static function current(): int
    {
        $manifest = public_path('build/manifest.json');

        return is_file($manifest) ? (int) filemtime($manifest) : 0;
    }
}
