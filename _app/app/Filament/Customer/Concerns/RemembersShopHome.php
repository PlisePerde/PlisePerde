<?php

declare(strict_types=1);

namespace App\Filament\Customer\Concerns;

use App\Services\Routing\ContentUrl;
use App\Services\Routing\CustomerPanelPaths;

/**
 * Where a sign-in or verification sends a member who asked for no particular page in another language than the main one: that
 * language's home page. Filament's own fallback is the unprefixed home page, which is right for the main language (ADR-0754).
 */
trait RemembersShopHome
{
    private function returnToTheShopInThisLanguage(bool $leaving): void
    {
        $paths = app(CustomerPanelPaths::class);
        $locale = $paths->locale();

        if ($leaving && $locale !== $paths->defaultLocale() && ! session()->has('url.intended')) {
            session()->put('url.intended', app(ContentUrl::class)->home($locale));
        }
    }
}
