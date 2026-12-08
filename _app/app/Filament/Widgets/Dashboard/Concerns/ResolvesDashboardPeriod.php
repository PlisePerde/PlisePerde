<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Dashboard\Concerns;

use App\Services\Localization\ShopClock;
use App\Services\Reports\ReportPeriod;
use Carbon\CarbonImmutable;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

/**
 * The date range a dashboard widget shows. The dashboard filter state lives in the browser and arrives unvalidated, so a missing,
 * untidy or upside-down range falls back to the default range (`dashboard.default_range_days` days ending today) instead of failing.
 */
trait ResolvesDashboardPeriod
{
    use InteractsWithPageFilters;

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    protected function period(): array
    {
        $today = CarbonImmutable::parse(app(ShopClock::class)->today());

        return ReportPeriod::of($this->pageFilters ?? []) ?? [$today->subDays(config()->integer('dashboard.default_range_days') - 1), $today];
    }
}
