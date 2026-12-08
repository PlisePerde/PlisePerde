<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\Locale;
use App\Services\Routing\AdminRouteRefresher;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * The route table is built from the active languages: switching one on or off, or changing the main one, rebuilds a
 * cached route table once the change is committed (queues-scheduler §3.1, routing.md §8).
 */
final readonly class LocaleRoutesObserver
{
    private const array ROUTE_COLUMNS = ['code', 'is_active', 'is_default'];

    public function __construct(private AdminRouteRefresher $routes) {}

    public function saved(Locale $locale): void
    {
        if ($locale->wasRecentlyCreated || $locale->wasChanged(self::ROUTE_COLUMNS)) {
            $this->rebuild();
        }
    }

    public function deleted(): void
    {
        $this->rebuild();
    }

    private function rebuild(): void
    {
        if (! app()->routesAreCached()) {
            return;
        }

        DB::afterCommit(function (): void {
            try {
                $this->routes->refresh();
            } catch (Throwable $exception) {
                // The old cache is already dropped, so the routes are read from the files until the next deploy.
                report($exception);
            }
        });
    }
}
