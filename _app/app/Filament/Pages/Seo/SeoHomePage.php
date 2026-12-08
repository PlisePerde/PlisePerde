<?php

declare(strict_types=1);

namespace App\Filament\Pages\Seo;

use App\Filament\Concerns\ShowsMenuTabs;
use App\Services\Routing\ContentUrl;
use App\ValueObjects\SeoTarget;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

final class SeoHomePage extends SeoRoutePage
{
    use ShowsMenuTabs;

    #[\Override]
    protected static ?string $slug = 'seo-home';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHome;

    protected static function siteUrl(): string
    {
        return app(ContentUrl::class)->home();
    }

    protected static function routeKey(): string
    {
        return SeoTarget::ROUTE_HOME;
    }
}
