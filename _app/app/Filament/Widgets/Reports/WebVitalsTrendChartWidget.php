<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Reports;

use App\Filament\Pages\WebVitalsReport;
use App\Filament\Widgets\Reports\Support\ChoosesWebVital;
use App\Filament\Widgets\Reports\Support\ReportCategoryChartWidget;
use App\Services\Analytics\WebVitalsReport as WebVitalsFigures;
use Carbon\CarbonImmutable;

/**
 * The 75th percentile of the picked metric (LCP, INP or CLS) per shop day of the range.
 */
final class WebVitalsTrendChartWidget extends ReportCategoryChartWidget
{
    use ChoosesWebVital;

    #[\Override]
    protected int|string|array $columnSpan = 'full';

    protected static function reportPage(): string
    {
        return WebVitalsReport::class;
    }

    public function getHeading(): string
    {
        return __('admin_reports.web_vitals.trend_heading');
    }

    protected function chartType(): string
    {
        return 'line';
    }

    protected function seriesLabel(): string
    {
        return __('admin_reports.web_vitals.p75', ['metric' => $this->metric()]);
    }

    protected function categories(): array
    {
        $metric = $this->metric();
        $found = $this->remember(WebVitalsFigures::class.':trend', static fn (CarbonImmutable $from, CarbonImmutable $to): array => app(WebVitalsFigures::class)->dailyP75($from, $to, $metric), $metric);
        $format = config()->string('regional.date_format');
        $days = [];

        foreach ($found ?? [] as $day => $value) {
            $days[date($format, (int) strtotime($day))] = $value;
        }

        return $days;
    }

    /**
     * A percentile is not added up: the caption names the latest day.
     *
     * @param  non-empty-array<string, int>  $figures
     */
    protected function summary(array $figures): string
    {
        $day = array_key_last($figures);

        return (string) __('admin_reports.web_vitals.trend_summary', ['metric' => $this->metric(), 'value' => $this->formatted($figures[$day]), 'day' => $day]);
    }
}
