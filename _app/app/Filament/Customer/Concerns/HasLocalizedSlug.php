<?php

declare(strict_types=1);

namespace App\Filament\Customer\Concerns;

use App\Services\Routing\CustomerPanelPaths;
use Filament\Facades\Filament;
use Filament\Panel;

/**
 * The page's address in the language of the panel it is registered in (ADR-0754): "hesabim" in the main language's panel,
 * "en/my-account" in the English one. The key names the page in `urls.customer_panel`, which the storefront links read too.
 */
trait HasLocalizedSlug
{
    abstract protected static function addressKey(): string;

    public static function getSlug(?Panel $panel = null): string
    {
        $paths = app(CustomerPanelPaths::class);
        $panel ??= Filament::getCurrentPanel();

        return $paths->address(static::addressKey(), $paths->localeOfPanel($panel?->getId()));
    }
}
