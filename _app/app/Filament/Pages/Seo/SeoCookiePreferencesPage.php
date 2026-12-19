<?php

declare(strict_types=1);

namespace App\Filament\Pages\Seo;

use App\Services\Localization\Locales;
use App\Services\Routing\StorePages;
use App\ValueObjects\SeoTarget;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

final class SeoCookiePreferencesPage extends SeoRoutePage
{
    #[\Override]
    protected static ?string $slug = 'seo-page-cookie-preferences';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    protected static function siteUrl(): string
    {
        return app(StorePages::class)->path('cookie.preferences', app(Locales::class)->default()->code);
    }

    protected static function routeKey(): string
    {
        return SeoTarget::STORE_PAGE_PREFIX.'cookie.preferences';
    }
}
