<?php

declare(strict_types=1);

namespace App\Services\Cache;

use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * The first request after a new release empties the application cache once, so values cached by the old code (or while a database
 * was being imported) never outlive a deploy and nobody has to empty the cache tables by hand. The stamp of the last emptied release
 * is a file under the cache data folder, which the deploy repository ignores.
 */
final class ReleaseCacheFlush
{
    public static function run(): void
    {
        $stamp = (string) DeployStamp::current();
        $marker = storage_path('framework/cache/data/release-stamp');

        if (is_file($marker) && trim((string) file_get_contents($marker)) === $stamp) {
            return;
        }

        try {
            Cache::flush();
        } catch (Throwable) {
            // No database yet (a fresh install or an import in progress): the next request tries again.
            return;
        }

        if (! is_dir(dirname($marker))) {
            mkdir(dirname($marker), 0775, true);
        }

        file_put_contents($marker, $stamp, LOCK_EX);
    }
}
