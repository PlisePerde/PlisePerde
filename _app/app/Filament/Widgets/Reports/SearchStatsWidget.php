<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Reports;

use App\Filament\Pages\SearchAnalytics;
use App\Filament\Widgets\Reports\Support\ReadsReportPeriod;
use App\Services\Localization\Locales;
use App\Services\Localization\MoneyFormatter;
use App\Services\Search\SearchTotals;
use Carbon\CarbonImmutable;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * Searches, empty searches and their share for the picked period, beside the period before it (BZ-01).
 */
final class SearchStatsWidget extends StatsOverviewWidget
{
    use ReadsReportPeriod;

    protected static function reportPage(): string
    {
        return SearchAnalytics::class;
    }

    /**
     * @return list<Stat>
     */
    protected function getStats(): array
    {
        $locales = app(Locales::class);
        $locale = $this->pageFilters['locale'] ?? $locales->default()->code;

        if (! is_string($locale) || ! $locales->isActive($locale)) {
            return [];
        }

        $figures = $this->remember(SearchTotals::class, static fn (CarbonImmutable $from, CarbonImmutable $to): array => app(SearchTotals::class)->between($from, $to, $locale), $locale);

        if ($figures === null) {
            return [];
        }

        $before = static fn (int $value): string => (string) __('order_ops.search_stats.previous', ['value' => $value]);

        return [
            Stat::make(__('order_ops.search_stats.total'), $figures['total'])->description($before($figures['previous_total'])),
            Stat::make(__('order_ops.search_stats.empty'), $figures['empty'])->description($before($figures['previous_empty'])),
            Stat::make(__('order_ops.search_stats.empty_share'), $figures['empty_bp'] === null ? '—' : app(MoneyFormatter::class)->percent($figures['empty_bp'], app()->getLocale()))->description(__('order_ops.search_stats.definition')),
        ];
    }
}
