<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Reports;

use App\Filament\Pages\WebVitalsReport;
use App\Filament\Widgets\Reports\Support\ChoosesWebVital;
use App\Filament\Widgets\Reports\Support\ReportCategoryChartWidget;
use App\Services\Analytics\WebVitalsReport as WebVitalsFigures;
use Carbon\CarbonImmutable;

/**
 * The 75th percentile of the picked metric per page type, the slowest first.
 */
final class WebVitalsPageTypeChartWidget extends ReportCategoryChartWidget
{
    use ChoosesWebVital;

    protected static function reportPage(): string
    {
        return WebVitalsReport::class;
    }

    public function getHeading(): string
    {
        return __('admin_reports.web_vitals.page_type_heading');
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
        return __('admin_reports.web_vitals.p75', ['metric' => $this->metric()]);
    }

    protected function categories(): array
    {
        $metric = $this->metric();
        $figures = $this->remember(WebVitalsFigures::class, static fn (CarbonImmutable $from, CarbonImmutable $to): array => app(WebVitalsFigures::class)->between($from, $to));
        $types = [];

        foreach ($figures['by_page_type'] ?? [] as $row) {
            if (($row['p75'][$metric] ?? null) !== null) {
                $types[$row['name']] = $row['p75'][$metric];
            }
        }

        arsort($types);

        return array_slice($types, 0, config()->integer('dashboard.chart_bar_limit'), true);
    }

    /**
     * A percentile is not added up: the caption names the slowest page type.
     *
     * @param  non-empty-array<string, int>  $figures
     */
    protected function summary(array $figures): string
    {
        $slowest = array_key_first($figures);

        return (string) __('admin_reports.web_vitals.page_type_summary', ['metric' => $this->metric(), 'type' => $slowest, 'value' => $this->formatted($figures[$slowest])]);
    }
}
