<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Reports;

use App\Filament\Pages\AbandonedCartReport;
use App\Filament\Widgets\Reports\Support\ReportCategoryChartWidget;
use App\Services\Reports\AbandonedRecoveryTrend;
use Carbon\CarbonImmutable;

/**
 * The share of the checkouts started on each shop day that ended in a sold order, in whole percent.
 */
final class AbandonedRecoveryTrendChartWidget extends ReportCategoryChartWidget
{
    #[\Override]
    protected int|string|array $columnSpan = 'full';

    protected static function reportPage(): string
    {
        return AbandonedCartReport::class;
    }

    public function getHeading(): string
    {
        return __('admin_reports.abandoned.trend_heading');
    }

    protected function chartType(): string
    {
        return 'line';
    }

    protected function seriesLabel(): string
    {
        return __('admin_reports.abandoned.recovery_percent');
    }

    protected function categories(): array
    {
        $found = $this->remember(AbandonedRecoveryTrend::class, static fn (CarbonImmutable $from, CarbonImmutable $to): array => app(AbandonedRecoveryTrend::class)->between($from, $to));
        $format = config()->string('regional.date_format');
        $days = [];

        foreach ($found ?? [] as $day => $figures) {
            $days[date($format, (int) strtotime($day))] = $figures['percent'];
        }

        return $days;
    }

    /**
     * Percentages are not added up: the caption gives the best day.
     *
     * @param  non-empty-array<string, int>  $figures
     */
    protected function summary(array $figures): string
    {
        $best = array_keys($figures, max($figures), true)[0];

        return (string) __('admin_reports.abandoned.trend_summary', ['day' => $best, 'percent' => $figures[$best]]);
    }
}
