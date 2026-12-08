<?php

declare(strict_types=1);

namespace App\Listeners\Settings;

use App\Services\Routing\AdminRouteRefresher;
use App\Services\Routing\FormerAdminPaths;
use App\Settings\SecuritySettings;
use Illuminate\Support\Facades\Cache;
use Spatie\LaravelSettings\Events\SavingSettings;
use Spatie\LaravelSettings\Events\SettingsSaved;
use Throwable;

/**
 * Every writer of the security settings (the console path changer, the settings page, the settings importer) moves the admin
 * panel through one rule: the route table is rebuilt so the new path works and the old one closes at once. A change of the admin
 * path only stays when that rebuild succeeds; otherwise the previous path is saved again (YON-20).
 */
final class RefreshRoutesOnSecuritySettingsSaved
{
    private const string LOCK = 'admin-route-refresh';

    private const int LOCK_SECONDS = 60;

    private static ?string $previousPath = null;

    private static bool $restoring = false;

    public function __construct(private readonly AdminRouteRefresher $routes, private readonly FormerAdminPaths $formerPaths) {}

    public function handleSaving(SavingSettings $event): void
    {
        if ($event->settings instanceof SecuritySettings && ! self::$restoring) {
            $previous = $event->originalValues?->get('admin_path');
            self::$previousPath = is_string($previous) ? $previous : null;
        }
    }

    public function handle(SettingsSaved $event): void
    {
        $settings = $event->settings;

        if (! $settings instanceof SecuritySettings || self::$restoring) {
            return;
        }

        try {
            // Two saves at once must not clear and rebuild the route cache into each other.
            Cache::lock(self::LOCK, self::LOCK_SECONDS)->block(self::LOCK_SECONDS, fn () => $this->routes->refresh());
        } catch (Throwable $exception) {
            $this->restorePreviousPath($settings);

            throw $exception;
        }

        // A path the panel moved away from stays reserved for good (URL-25).
        if (self::$previousPath !== null && self::$previousPath !== $settings->admin_path) {
            $this->formerPaths->remember(self::$previousPath);
        }
    }

    /**
     * The failed rebuild left no route cache, so the application reads its routes from the files and the restored path works at once.
     */
    private function restorePreviousPath(SecuritySettings $settings): void
    {
        if (self::$previousPath === null || self::$previousPath === $settings->admin_path) {
            return;
        }

        self::$restoring = true;

        try {
            $settings->admin_path = self::$previousPath;
            $settings->save();
        } finally {
            self::$restoring = false;
        }
    }
}
