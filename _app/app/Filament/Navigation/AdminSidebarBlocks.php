<?php

declare(strict_types=1);

namespace App\Filament\Navigation;

use Filament\Facades\Filament;
use Illuminate\Support\Facades\Auth;

/**
 * The two blocks around the admin menu. Render hooks are global in Filament, so each block checks the panel itself.
 */
final class AdminSidebarBlocks
{
    /** Above the menu: the buttons that fold all groups; on a settings screen also the way back and the settings search. */
    public static function header(): string
    {
        if (! self::inAdminPanel()) {
            return '';
        }

        return view(app(AdminNavigation::class)->isSettingsScreen() ? 'filament.navigation.settings-header' : 'filament.navigation.main-header')->render();
    }

    /** Fixed under the main menu: the settings entry and the own account. */
    public static function pinned(): string
    {
        if (! self::inAdminPanel() || app(AdminNavigation::class)->isSettingsScreen()) {
            return '';
        }

        return view('filament.navigation.pinned', ['groups' => app(AdminNavigation::class)->pinnedGroups()])->render();
    }

    private static function inAdminPanel(): bool
    {
        return Auth::check() && Filament::getCurrentPanel()?->getId() === 'admin';
    }
}
