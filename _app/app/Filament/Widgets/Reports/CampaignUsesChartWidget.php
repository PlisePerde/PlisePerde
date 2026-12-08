<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Reports;

use App\Filament\Pages\CampaignReport;
use App\Filament\Widgets\Reports\Support\ReportCategoryChartWidget;
use App\Services\Reports\CampaignReport as CampaignReportData;

/**
 * How often each campaign was used, a bar per campaign and currency (whole numbers; the busiest ones).
 */
final class CampaignUsesChartWidget extends ReportCategoryChartWidget
{
    protected static function reportPage(): string
    {
        return CampaignReport::class;
    }

    public function getHeading(): string
    {
        return __('admin_reports.campaign.chart_heading');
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
        return __('admin_reports.campaign.uses');
    }

    protected function categories(): array
    {
        $report = $this->report(CampaignReportData::class);
        $uses = [];

        foreach (collect(is_array($report) ? $report : [])->sortByDesc('uses')->take(config()->integer('dashboard.chart_bar_limit')) as $row) {
            $uses[$row['promotion'].' · '.$row['currency']] = $row['uses'];
        }

        return $uses;
    }
}
