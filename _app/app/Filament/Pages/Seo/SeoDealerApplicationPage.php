<?php

declare(strict_types=1);

namespace App\Filament\Pages\Seo;

use App\Services\Localization\Locales;
use App\Services\Routing\StorePages;
use App\ValueObjects\SeoTarget;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

final class SeoDealerApplicationPage extends SeoRoutePage
{
    #[\Override]
    protected static ?string $slug = 'seo-page-dealer-application';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingStorefront;

    protected static function siteUrl(): string
    {
        return app(StorePages::class)->path('dealer.application', app(Locales::class)->default()->code);
    }

    protected static function routeKey(): string
    {
        return SeoTarget::STORE_PAGE_PREFIX.'dealer.application';
    }
}
