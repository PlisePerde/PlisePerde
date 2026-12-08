<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Models\User;
use Illuminate\Support\Facades\Auth;

/**
 * One place that decides whether the signed-in staff member may see a dashboard or report widget. Filament's own default is
 * "everybody" (`canView()` returns true), so every widget must call this explicitly.
 */
final class DashboardWidgetAccess
{
    /**
     * True only when the signed-in user holds every given permission (the super admin passes through the gate).
     */
    public static function allows(string ...$permissions): bool
    {
        $user = Auth::user();

        if (! $user instanceof User || $permissions === []) {
            return false;
        }

        return array_all($permissions, fn ($permission) => $user->can($permission));
    }
}
