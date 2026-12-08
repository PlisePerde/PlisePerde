<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Dashboard;

use App\Filament\Resources\FxRates\FxRateResource;
use App\Filament\Widgets\Dashboard\Concerns\ShowsStatsFailure;
use App\Filament\Widgets\DashboardWidgetAccess;
use App\Services\Regions\BaseCurrency;
use App\Services\Regions\FxRateFigure;
use App\Services\Regions\NewestFxRate;
use App\Settings\RegionSettings;
use Carbon\CarbonInterface;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

/**
 * W9: the newest stored exchange rate of every foreign currency a zone sells in, with a "missing" or "stale" mark
 * (admin-dashboard-widgets.md §6.10). The age follows `fetched_at`, never `rate_date`: over a weekend the rate date stays on Friday
 * and that is normal. The currencies are the ones the rate updater itself refreshes.
 */
final class FxRateStatusWidget extends StatsOverviewWidget
{
    use ShowsStatsFailure;

    #[\Override]
    protected static ?int $sort = 11;

    #[\Override]
    protected int|string|array $columnSpan = 2;

    #[\Override]
    protected ?string $pollingInterval = '60s.visible';

    public static function canView(): bool
    {
        return DashboardWidgetAccess::allows('View:FxRateStatusWidget');
    }

    protected function getHeading(): string
    {
        return __('admin_dashboard.fx.heading');
    }

    /** As many columns as there are rates to show, so a single card leaves no empty half (D-13). */
    #[\Override]
    protected function getColumns(): int
    {
        return max(1, min(2, count($this->getCachedStats())));
    }

    /**
     * @return list<Stat>
     */
    protected function getStats(): array
    {
        $currencies = DB::table('zones')->where('is_active', true)->where('currency_code', '<>', app(BaseCurrency::class)->code())->distinct()->orderBy('currency_code')->pluck('currency_code');
        $link = FxRateResource::canViewAny() ? FxRateResource::getUrl('index') : null;

        if ($currencies->isEmpty()) {
            return [Stat::make(__('admin_dashboard.fx.none'), '—')->color('gray')->url($link)];
        }

        $newest = app(NewestFxRate::class);
        $staleBefore = now('UTC')->subHours(app(RegionSettings::class)->fx_stale_after_hours);
        $stats = [];

        foreach ($currencies as $currency) {
            $rate = $newest->newestOfAnyAge((string) $currency);
            $label = __('admin_dashboard.fx.one', ['currency' => $currency]);

            if ($rate === null) {
                $stats[] = Stat::make($label, '—')->description(__('admin_dashboard.fx.missing'))->color('danger')->url($link);

                continue;
            }

            $stale = $rate->is_stale || $rate->fetched_at->lt($staleBefore);
            $stats[] = Stat::make($label, FxRateFigure::format($rate))
                ->description(implode(' · ', [
                    $stale ? __('admin_dashboard.fx.stale') : __('admin_dashboard.fx.fresh'),
                    $rate->rate_date->format(config()->string('regional.date_format')),
                    __('admin_dashboard.fx.sources.'.$rate->source->value),
                    $rate->fetched_at->diffForHumans(now(), ['parts' => 1, 'syntax' => CarbonInterface::DIFF_RELATIVE_TO_NOW]),
                ]))
                ->color($stale ? 'danger' : 'success')
                ->url($link);
        }

        return $stats;
    }
}
