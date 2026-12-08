<?php

declare(strict_types=1);

namespace App\Filament\Pages\Seo;

use App\Filament\Concerns\ShowsMenuTabs;
use App\Services\Localization\Locales;
use App\Services\Routing\StorePages;
use App\ValueObjects\SeoTarget;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

final class SeoBlogIndexPage extends SeoRoutePage
{
    use ShowsMenuTabs;

    #[\Override]
    protected static ?string $slug = 'seo-blog-index';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedNewspaper;

    protected static function siteUrl(): string
    {
        return app(StorePages::class)->path('blog', app(Locales::class)->default()->code);
    }

    protected static function routeKey(): string
    {
        return SeoTarget::ROUTE_BLOG_INDEX;
    }
}
