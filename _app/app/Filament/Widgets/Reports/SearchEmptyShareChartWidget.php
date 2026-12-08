<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Reports;

use App\Filament\Pages\SearchAnalytics;
use App\Filament\Widgets\Reports\Support\ReadsSearchLocale;
use App\Filament\Widgets\Reports\Support\ReportCategoryChartWidget;
use App\Services\Search\SearchDailySeries;

/**
 * The share of searches that found nothing per shop day, in whole percent (days without any search are drawn as 0).
 */
final class SearchEmptyShareChartWidget extends ReportCategoryChartWidget
{
    use ReadsSearchLocale;

    protected static function reportPage(): string
    {
        return SearchAnalytics::class;
    }

    public function getHeading(): string
    {
        return __('admin_reports.search.share_heading');
    }

    protected function chartType(): string
    {
        return 'line';
    }

    protected function seriesLabel(): string
    {
        return __('admin_reports.search.share_series');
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
            $days[date($format, (int) strtotime($day))] = $figures['total'] === 0 ? 0 : intdiv($figures['empty'] * 200 + $figures['total'], 2 * $figures['total']);
        }

        return $days;
    }

    protected function summary(array $figures): string
    {
        return (string) __('admin_reports.search.share_summary', ['highest' => max($figures), 'average' => intdiv(array_sum($figures) * 2 + count($figures), 2 * count($figures))]);
    }

    protected function formatted(int $value): string
    {
        return '%'.$value;
    }
}
