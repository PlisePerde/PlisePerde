<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Dashboard\Concerns;

use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\QueryException;

/**
 * A card whose query fails shows one danger card instead of breaking the dashboard; the error is reported, never shown.
 */
trait ShowsStatsFailure
{
    /**
     * @return array<Stat>
     */
    #[\Override]
    protected function getCachedStats(): array
    {
        try {
            return parent::getCachedStats();
        } catch (QueryException $exception) {
            report($exception);

            return [Stat::make(__('admin_dashboard.failure.heading'), '—')->description(__('admin_dashboard.failure.help'))->color('danger')];
        }
    }
}
