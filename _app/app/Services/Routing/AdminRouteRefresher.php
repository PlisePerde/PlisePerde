<?php

declare(strict_types=1);

namespace App\Services\Routing;

use Illuminate\Support\Facades\Artisan;

/**
 * Drops the cached route table and rebuilds it when the shop runs with cached routes (the production setup), so a changed
 * admin path takes effect at once instead of the old path staying open or the site silently falling back to uncached routing.
 */
final readonly class AdminRouteRefresher
{
    public function refresh(): void
    {
        $cached = app()->routesAreCached();
        Artisan::call('route:clear');

        if ($cached) {
            Artisan::call('route:cache');
        }
    }
}
