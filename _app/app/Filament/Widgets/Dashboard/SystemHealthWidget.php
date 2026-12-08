<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Dashboard;

use App\Filament\Widgets\Dashboard\Concerns\ShowsStatsFailure;
use App\Filament\Widgets\DashboardWidgetAccess;
use App\Services\Operations\Health\HealthFinding;
use App\Services\Operations\Health\HealthSnapshot;
use App\Settings\GeneralSettings;
use Carbon\CarbonImmutable;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * W13: the verdict of the last `ops:health` run, one card per probe (admin-dashboard-widgets.md §6.14). It measures nothing itself.
 */
final class SystemHealthWidget extends StatsOverviewWidget
{
    use ShowsStatsFailure;

    /** Card label key => metric ids it sums up (monitoring.md section 3); the order is the order of the cards. */
    private const array PROBES = [
        'database' => ['database'],
        'scheduler' => ['M2'],
        'backup' => ['M13', 'M14', 'M15'],
        'queue' => ['M4', 'M5'],
        'outbox' => ['M6'],
        'webhooks' => ['M7'],
        'stalled' => ['M8', 'M9', 'M10'],
        'reconciliation' => ['M11', 'M12', 'M27'],
        'fx' => ['M16'],
        'sms' => ['M17'],
        'feed' => ['M25'],
        'performance' => ['M21', 'M22', 'M23'],
        'carriers' => ['M28'],
        'logins' => ['M26'],
        'search' => ['search_latency', 'search_index_threshold'],
        'settings_keys' => ['settings_keys'],
        'disk' => ['M18'],
    ];

    /** Cards that stay meaningful while the database is unreachable; the monitor skips every other measurement. */
    private const array WITHOUT_DATABASE = ['database', 'scheduler', 'disk'];

    #[\Override]
    protected static ?int $sort = 14;

    #[\Override]
    protected int|string|array $columnSpan = 'full';

    #[\Override]
    protected ?string $pollingInterval = '60s.visible';

    public static function canView(): bool
    {
        return DashboardWidgetAccess::allows('View:SystemHealthWidget');
    }

    protected function getHeading(): string
    {
        return __('admin_dashboard.health.heading');
    }

    protected function getDescription(): ?string
    {
        $snapshot = app(HealthSnapshot::class)->read();

        return $snapshot === null ? null : trans()->string('admin_dashboard.health.checked', ['when' => $this->checkedAt($snapshot['checked_at'])->setTimezone(app(GeneralSettings::class)->timezone)->diffForHumans()]);
    }

    /**
     * @return list<Stat>
     */
    protected function getStats(): array
    {
        $snapshot = app(HealthSnapshot::class)->read();

        if ($snapshot === null) {
            return [Stat::make(__('admin_dashboard.health.heading'), __('admin_dashboard.health.never'))->color('gray')];
        }

        $worst = [];

        foreach ($snapshot['findings'] as $finding) {
            if (($worst[$finding['code']] ?? null) !== HealthFinding::P1) {
                $worst[$finding['code']] = $finding['severity'];
            }
        }

        $stats = [];

        if ($this->checkedAt($snapshot['checked_at'])->diffInMinutes(now(), true) > config()->integer('dashboard.health_stale_minutes')) {
            $stats[] = Stat::make(__('admin_dashboard.health.heading'), __('admin_dashboard.health.stale'))->color('warning');
        }

        foreach (self::PROBES as $label => $codes) {
            $found = array_intersect_key($worst, array_flip($codes));

            [$state, $color] = match (true) {
                isset($worst['database']) && ! in_array($label, self::WITHOUT_DATABASE, true) => ['unchecked', 'gray'],
                $found === [] => ['healthy', 'success'],
                in_array(HealthFinding::P1, $found, true) => ['problem', 'danger'],
                default => ['warning', 'warning'],
            };

            $stats[] = Stat::make(__('admin_dashboard.health.probes.'.$label), __('admin_dashboard.health.states.'.$state))->color($color);
        }

        return $stats;
    }

    private function checkedAt(string $iso): CarbonImmutable
    {
        return CarbonImmutable::parse($iso, 'UTC');
    }
}
