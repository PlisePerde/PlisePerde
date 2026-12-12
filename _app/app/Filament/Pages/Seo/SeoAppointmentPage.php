<?php

declare(strict_types=1);

namespace App\Filament\Pages\Seo;

use App\Services\Localization\Locales;
use App\Services\Routing\StorePages;
use App\ValueObjects\SeoTarget;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

final class SeoAppointmentPage extends SeoRoutePage
{
    #[\Override]
    protected static ?string $slug = 'seo-page-appointment-request';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static function siteUrl(): string
    {
        return app(StorePages::class)->path('appointment.request', app(Locales::class)->default()->code);
    }

    protected static function routeKey(): string
    {
        return SeoTarget::STORE_PAGE_PREFIX.'appointment.request';
    }
}
