<?php

declare(strict_types=1);

namespace App\Services\Cache;

use BladeUI\Icons\Factory as IconFactory;
use BladeUI\Icons\IconsManifest;
use Filament\Facades\Filament;
use Illuminate\Container\Container;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Facade;
use Throwable;

/**
 * DPL-11 on a hosting without SSH (deployment.md §4.2, ADR-0818): "Update from Remote" runs no command, so the first web request of a
 * new release builds the configuration, route, event, Filament component and Blade icon caches itself. Without them every request
 * reads the configuration files, registers every route and scans the icon sets again.
 *
 * Runs only on a release built by deploy/build-github-release.sh (its `release` file exists) in production; local work, tests and the
 * SSH deploy (deploy/activate.sh runs optimize itself) never reach it. The caches are built after the response has been sent, so the
 * visitor never waits for them, and config:cache / route:cache boot a second application in this process, which becomes the
 * container instance: the original one is put back afterwards. A changed .env also rebuilds the configuration cache, because a cached
 * configuration no longer reads that file. A failed build drops every cache it wrote, so the shop keeps working uncached, and is
 * tried again after RETRY_SECONDS instead of on every request.
 */
final class ReleaseOptimizer
{
    private const int RETRY_SECONDS = 600;

    private const array BUILD = ['config:cache', 'route:cache', 'event:cache'];

    private const array CLEAR = ['config:clear', 'route:clear', 'event:clear', 'filament:clear-cached-components'];

    private static bool $running = false;

    public static function run(): void
    {
        $app = app();

        if (self::$running || ! $app->isProduction() || $app->runningInConsole() || ! is_file($app->basePath('release'))) {
            return;
        }

        if (self::isDue(self::marker(), (string) DeployStamp::current())) {
            $app->terminating(static fn () => self::optimize($app));
        }
    }

    /**
     * Builds the caches under a lock that only one request at a time holds; the others go on uncached.
     */
    public static function optimize(Application $app): void
    {
        $marker = self::marker();
        $stamp = (string) DeployStamp::current();
        $lock = self::lock($marker.'.lock');

        if ($lock === null) {
            return;
        }

        self::$running = true;

        try {
            if (self::isDue($marker, $stamp)) {
                self::build($app, $marker, $stamp);
            }
        } finally {
            self::$running = false;
            self::restore($app);
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    private static function marker(): string
    {
        return storage_path('framework/cache/data/release-optimized');
    }

    private static function isDue(string $marker, string $stamp): bool
    {
        $written = is_file($marker) ? explode(':', trim((string) file_get_contents($marker))) : [];

        if (($written[0] ?? null) !== $stamp) {
            return true;
        }

        if (($written[1] ?? null) === 'failed') {
            return time() - (int) ($written[2] ?? 0) >= self::RETRY_SECONDS;
        }

        $config = app()->getCachedConfigPath();
        $environment = app()->environmentFilePath();

        return ! is_file($config) || (is_file($environment) && filemtime($environment) > filemtime($config));
    }

    /**
     * @return resource|null
     */
    private static function lock(string $path)
    {
        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0775, true);
        }

        $handle = fopen($path, 'c');

        if ($handle === false) {
            return null;
        }

        if (! flock($handle, LOCK_EX | LOCK_NB)) {
            fclose($handle);

            return null;
        }

        return $handle;
    }

    private static function build(Application $app, string $marker, string $stamp): void
    {
        try {
            // This request took the panel screens from the list of the previous release; left in place, the list is copied on for ever and
            // a new screen has a menu entry but no route (ADR-0859). Without the file the new applications below look for the screens themselves.
            self::forgetPanelScreens();

            foreach (self::BUILD as $command) {
                if (Artisan::call($command) !== 0) {
                    throw new ReleaseOptimizerFailed($command);
                }

                self::restore($app);
            }

            self::cachePanelScreens($app);

            // icons:cache is registered for the console only; the manifest is written the way that command writes it.
            $app->make(IconsManifest::class)->write($app->make(IconFactory::class)->all());

            file_put_contents($marker, $stamp.':built', LOCK_EX);
        } catch (Throwable $exception) {
            self::restore($app);
            report($exception);
            self::clear($app);
            file_put_contents($marker, $stamp.':failed:'.time(), LOCK_EX);
        }
    }

    private static function forgetPanelScreens(): void
    {
        foreach (Filament::getPanels() as $panel) {
            (new Filesystem)->delete($panel->getComponentCachePath());
        }
    }

    /**
     * The command filament:cache-components writes down the list this process already holds, so a second application, which found the
     * screens of the new release, writes it.
     */
    private static function cachePanelScreens(Application $app): void
    {
        $fresh = require $app->bootstrapPath('app.php');

        try {
            $fresh->make(Kernel::class)->bootstrap();

            foreach ($fresh->make('filament')->getPanels() as $panel) {
                $panel->cacheComponents();
            }
        } finally {
            self::restore($app);
        }
    }

    private static function clear(Application $app): void
    {
        foreach (self::CLEAR as $command) {
            rescue(static fn (): int => Artisan::call($command), 1);
            self::restore($app);
        }

        rescue(static fn (): bool => $app->make(IconsManifest::class)->delete(), false);
    }

    private static function restore(Application $app): void
    {
        Container::setInstance($app);
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($app);
    }
}
