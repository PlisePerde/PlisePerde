<?php

declare(strict_types=1);

namespace App\Filament\Concerns;

use App\Filament\Navigation\AdminNavigation;
use Filament\Navigation\NavigationItem;
use Filament\Pages\Enums\SubNavigationPosition;
use Filament\Support\Components\Attributes\Unexposed;

/**
 * Draws the tabs of a shared menu link above the page; the addresses of the screens stay their own.
 */
trait ShowsMenuTabs
{
    /**
     * @return list<NavigationItem>
     */
    #[Unexposed]
    public function getSubNavigation(): array
    {
        return app(AdminNavigation::class)->tabsFor($this);
    }

    #[Unexposed]
    public static function getSubNavigationPosition(): SubNavigationPosition
    {
        return SubNavigationPosition::Top;
    }
}
