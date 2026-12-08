<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Reports;

use App\Filament\Pages\AbandonedCartReport;
use App\Filament\Widgets\Reports\Support\ReportCategoryChartWidget;
use App\Services\Reports\AbandonedCartReport as AbandonedCartReportData;

/**
 * Abandoned checkouts that were reminded, by the channel of the reminder, as a doughnut (a checkout counts once per channel).
 */
final class AbandonedChannelChartWidget extends ReportCategoryChartWidget
{
    protected static function reportPage(): string
    {
        return AbandonedCartReport::class;
    }

    public function getHeading(): string
    {
        return __('admin_reports.abandoned.channel_heading');
    }

    protected function chartType(): string
    {
        return 'doughnut';
    }

    protected function seriesLabel(): string
    {
        return __('order_ops.conversion.carts');
    }

    protected function categories(): array
    {
        $report = $this->report(AbandonedCartReportData::class);
        $channels = [];

        foreach (is_array($report) ? $report['by_channel'] : [] as $channel => $row) {
            if ($row['carts'] > 0) {
                $channels[(string) __('admin.notifications.channels.'.$channel)] = $row['carts'];
            }
        }

        arsort($channels);

        return $channels;
    }
}
