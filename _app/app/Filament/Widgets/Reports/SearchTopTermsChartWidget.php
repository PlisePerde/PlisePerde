<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Reports;

use App\Filament\Pages\SearchAnalytics;
use App\Filament\Widgets\Reports\Support\ReadsSearchLocale;
use App\Filament\Widgets\Reports\Support\ReportCategoryChartWidget;
use App\Services\Search\SearchLog;

/**
 * The most searched ('popular') or unanswered ('empty') queries of the range, a bar per query (this widget: popular).
 */
final class SearchTopTermsChartWidget extends ReportCategoryChartWidget
{
    use ReadsSearchLocale;

    protected static function reportPage(): string
    {
        return SearchAnalytics::class;
    }

    public function getHeading(): string
    {
        return __('admin_reports.search.top_heading');
    }

    protected function chartType(): string
    {
        return 'bar';
    }

    protected function horizontal(): bool
    {
        return true;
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

        $report = app(SearchLog::class)->report($period[0], $period[1], $locale, config()->integer('search.analytics_chart_terms'));

        return collect($report['popular'])->mapWithKeys(static fn (array $row): array => [$row['query'] => $row['searches']])->all();
    }
}
