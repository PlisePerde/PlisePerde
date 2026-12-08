<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Reports;

use App\Filament\Pages\SearchAnalytics;
use App\Filament\Widgets\Reports\Support\ReadsSearchLocale;
use App\Filament\Widgets\Reports\Support\ReportCategoryChartWidget;
use App\Services\Search\SearchDailySeries;

/**
 * Searches per shop day of the picked range and language (whole numbers).
 */
final class SearchDailyChartWidget extends ReportCategoryChartWidget
{
    use ReadsSearchLocale;

    protected static function reportPage(): string
    {
        return SearchAnalytics::class;
    }

    public function getHeading(): string
    {
        return __('admin_reports.search.daily_heading');
    }

    protected function chartType(): string
    {
        return 'line';
    }

    protected function seriesLabel(): string
    {
        return __('admin_reports.search.searches');
    }

    protected function categories(): array
    {
        $period = $this->period();
        $locale = $this->searchLocale();

        if ($period === null || $locale === null) {
            return [];
        }

        $format = config()->string('regional.date_format');
        $days = [];

        foreach (app(SearchDailySeries::class)->between($period[0], $period[1], $locale) as $day => $figures) {
            $days[date($format, (int) strtotime($day))] = $figures['total'];
        }

        return $days;
    }
}
