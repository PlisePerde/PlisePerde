<?php

declare(strict_types=1);

namespace App\Filament\Pages\Settings;

use BackedEnum;
use Filament\Support\Icons\Heroicon;

final class MaintenanceSettingsPage extends GroupSettingsPage
{
    #[\Override]
    protected static ?string $slug = 'maintenance-settings';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedWrenchScrewdriver;

    protected static function group(): string
    {
        return 'maintenance';
    }
}
