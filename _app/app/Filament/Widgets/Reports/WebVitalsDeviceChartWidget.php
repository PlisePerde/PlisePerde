<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Reports;

use App\Filament\Pages\WebVitalsReport;
use App\Filament\Widgets\Reports\Support\ReportCategoryChartWidget;
use App\Services\Analytics\WebVitalsReport as WebVitalsFigures;
use Carbon\CarbonImmutable;

/**
 * Samples of real visitors by device as a doughnut.
 */
final class WebVitalsDeviceChartWidget extends ReportCategoryChartWidget
{
    protected static function reportPage(): string
    {
        return WebVitalsReport::class;
    }

    public function getHeading(): string
    {
        return __('admin_reports.web_vitals.device_heading');
    }

    protected function chartType(): string
    {
        return 'doughnut';
    }

    protected function seriesLabel(): string
    {
        return __('admin_reports.web_vitals.samples_column');
    }

    protected function categories(): array
    {
        $figures = $this->remember(WebVitalsFigures::class, static fn (CarbonImmutable $from, CarbonImmutable $to): array => app(WebVitalsFigures::class)->between($from, $to));
        $devices = [];

        foreach ($figures['by_device'] ?? [] as $row) {
            $key = 'admin_reports.web_vitals.devices.'.$row['name'];
            $devices[trans()->has($key) ? (string) __($key) : $row['name']] = $row['samples'];
        }

        arsort($devices);

        return $devices;
    }
}
