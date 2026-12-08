<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Reports;

use App\Filament\Pages\CampaignReport;
use App\Filament\Widgets\Reports\Support\ReportCategoryChartWidget;
use App\Services\Regions\BaseCurrency;
use App\Services\Reports\CampaignReport as CampaignReportData;

/**
 * The discount each campaign gave in the range, in the base currency (campaigns of other currencies stay in the table: currencies
 * are never added together), the ten biggest.
 */
final class CampaignDiscountChartWidget extends ReportCategoryChartWidget
{
    protected static function reportPage(): string
    {
        return CampaignReport::class;
    }

    public function getHeading(): string
    {
        return __('admin_reports.campaign.discount_heading');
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
        return __('admin_reports.campaign.discount');
    }

    protected function currencyCode(): string
    {
        return app(BaseCurrency::class)->code();
    }

    protected function categories(): array
    {
        $report = $this->report(CampaignReportData::class);
        $discounts = [];

        foreach (collect(is_array($report) ? $report : [])->where('currency', $this->currencyCode())->where('discount_minor', '>', 0)->sortByDesc('discount_minor')->take(config()->integer('dashboard.chart_bar_limit')) as $row) {
            $discounts[$row['promotion']] = $row['discount_minor'];
        }

        return $discounts;
    }
}
