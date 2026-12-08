<?php

declare(strict_types=1);

namespace App\Filament\Pages\Settings;

use App\Filament\Concerns\ShowsMenuTabs;
use App\Models\Zone;
use App\Services\Regions\CountryZones;
use App\Services\Regions\RegionEstimator;
use App\Settings\RegionSettings;
use BackedEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

final class RegionSettingsPage extends GroupSettingsPage
{
    use ShowsMenuTabs;

    #[\Override]
    protected static ?string $slug = 'region-settings';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGlobeAlt;

    protected static function group(): string
    {
        return 'regions';
    }

    /**
     * Under the form: the rate in use per currency and what 100 of it costs with the margin typed above, before saving (CT-03).
     */
    #[\Override]
    public function content(Schema $schema): Schema
    {
        return $schema->components([$this->settingsForm(), RegionRateSection::make(fn (): int => (int) ($this->data[self::group()]['fx_margin_basis_points'] ?? app(RegionSettings::class)->fx_margin_basis_points))]);
    }

    /**
     * The country everyone falls back to has to be sold to, and only known detection sources are kept (CT-02).
     */
    #[\Override]
    protected function refusal(string $group, array $changed, array $submitted): ?string
    {
        if (in_array('detection_order', $changed, true) && array_diff(array_map(strval(...), (array) $submitted['detection_order']), RegionEstimator::SOURCES) !== []) {
            return (string) __('settings_rules.detection_source');
        }

        return in_array('default_country', $changed, true) && ! app(CountryZones::class)->activeZoneOf((string) $submitted['default_country']) instanceof Zone
            ? (string) __('settings_rules.country_not_sold')
            : null;
    }
}
