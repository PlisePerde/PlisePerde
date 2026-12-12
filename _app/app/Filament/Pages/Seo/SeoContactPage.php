<?php

declare(strict_types=1);

namespace App\Filament\Pages\Seo;

use App\Services\Localization\Locales;
use App\Services\Routing\StorePages;
use App\ValueObjects\SeoTarget;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

final class SeoContactPage extends SeoRoutePage
{
    #[\Override]
    protected static ?string $slug = 'seo-page-contact';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhone;

    protected static function siteUrl(): string
    {
        return app(StorePages::class)->path('contact', app(Locales::class)->default()->code);
    }

    protected static function routeKey(): string
    {
        return SeoTarget::STORE_PAGE_PREFIX.'contact';
    }
}
