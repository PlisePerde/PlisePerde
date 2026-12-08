<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Reports;

use App\Filament\Pages\WebVitalsReport;
use App\Filament\Widgets\Reports\Support\ReadsReportPeriod;
use App\Services\Analytics\WebVitalsFormat;
use App\Services\Analytics\WebVitalsReport as WebVitalsFigures;
use Carbon\CarbonImmutable;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * The 75th percentile of each Core Web Vital of real visitors, coloured by its rating, with the samples behind it (T-4.8.03).
 */
final class WebVitalsStatsWidget extends StatsOverviewWidget
{
    use ReadsReportPeriod;

    private const array COLORS = ['good' => 'success', 'needs_improvement' => 'warning', 'poor' => 'danger'];

    protected static function reportPage(): string
    {
        return WebVitalsReport::class;
    }

    /**
     * @return list<Stat>
     */
    protected function getStats(): array
    {
        $figures = $this->remember(WebVitalsFigures::class, static fn (CarbonImmutable $from, CarbonImmutable $to): array => app(WebVitalsFigures::class)->between($from, $to));

        if ($figures === null) {
            return [];
        }

        $enough = config()->integer('ops_alert.rum_minimum_samples');
        $stats = [];

        foreach ($figures['summary'] as $metric => $summary) {
            $description = $summary['p75'] === null
                ? (string) __('admin_reports.web_vitals.no_samples')
                : (string) __('admin_reports.web_vitals.samples', ['count' => $summary['samples'], 'good' => $summary['good_percent'], 'poor' => $summary['poor_percent']]);

            if ($summary['p75'] !== null && $summary['samples'] < $enough) {
                $description .= ' '.__('admin_reports.web_vitals.few', ['minimum' => $enough]);
            }

            $stats[] = Stat::make((string) __('admin_reports.web_vitals.metrics.'.$metric), WebVitalsFormat::value($metric, $summary['p75']))
                ->description($description)
                ->color($summary['rating'] === null ? 'gray' : self::COLORS[$summary['rating']]);
        }

        return $stats;
    }
}
