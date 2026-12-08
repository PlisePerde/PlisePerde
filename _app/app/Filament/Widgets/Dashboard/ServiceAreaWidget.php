<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Dashboard;

use App\Filament\Pages\Settings\ServiceSettingsPage;
use App\Filament\Widgets\Dashboard\Concerns\ShowsStatsFailure;
use App\Filament\Widgets\DashboardWidgetAccess;
use App\Models\Province;
use App\Services\Services\ServiceArea;
use App\Settings\ServiceSettings;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * W16: where the shop's own team measures and installs (CK-005, Q-114; admin-dashboard-widgets.md §6.17): the provinces and the
 * districts left out, with a link to the service settings. Members with an address in this area see `/randevular/`.
 */
final class ServiceAreaWidget extends StatsOverviewWidget
{
    use ShowsStatsFailure;

    #[\Override]
    protected static ?int $sort = 17;

    #[\Override]
    protected int|string|array $columnSpan = 2;

    public static function canView(): bool
    {
        return DashboardWidgetAccess::allows('View:ServiceAreaWidget');
    }

    protected function getHeading(): string
    {
        return __('admin_dashboard.service_area.heading');
    }

    /** One card fills the widget instead of a third of it (D-13). */
    #[\Override]
    protected function getColumns(): int
    {
        return 1;
    }

    /**
     * @return list<Stat>
     */
    protected function getStats(): array
    {
        $names = array_map(static fn (Province $province): string => $province->name, app(ServiceArea::class)->provinces());
        $excluded = count(app(ServiceSettings::class)->excluded_districts);
        $link = ServiceSettingsPage::canAccess() ? ServiceSettingsPage::getUrl() : null;

        if ($names === []) {
            return [Stat::make(__('admin_dashboard.service_area.label'), '—')->description(__('admin_dashboard.service_area.none'))->color('warning')->icon(Heroicon::OutlinedMapPin)->url($link)];
        }

        $notes = [implode(', ', $names)];

        if ($excluded > 0) {
            $notes[] = __('admin_dashboard.service_area.excluded', ['count' => $excluded]);
        }

        return [Stat::make(__('admin_dashboard.service_area.label'), __('admin_dashboard.service_area.provinces', ['count' => count($names)]))->description(implode(' · ', $notes))->color('success')->icon(Heroicon::OutlinedMapPin)->url($link)];
    }
}
