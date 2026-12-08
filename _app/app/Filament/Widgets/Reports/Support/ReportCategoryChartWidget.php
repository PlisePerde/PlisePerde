<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Reports\Support;

use App\Filament\Widgets\Concerns\BuildsCategoryChart;
use App\Services\Reports\ReportPeriod;
use Filament\Support\Components\Attributes\Unexposed;

/**
 * A report chart of one series of named whole numbers (see {@see BuildsCategoryChart}) for the page's picked range. The page's own
 * permission gates it before any figure is read; the range is validated by {@see ReportPeriod}.
 */
abstract class ReportCategoryChartWidget extends ReportChartWidget
{
    use BuildsCategoryChart;

    #[\Override]
    protected int|string|array $columnSpan = 1;

    #[Unexposed]
    public function getEmptyStateHeading(): string
    {
        return $this->failed() ? (string) __('admin_reports.chart.failure') : (string) __('admin_reports.common.empty');
    }

    protected function cacheVariant(): string
    {
        $period = $this->period();

        return $period === null ? 'none' : implode(':', [$period[0]->toDateString(), $period[1]->toDateString(), $this->dateBasis()->value, $this->extraVariant()]);
    }

    protected function extraVariant(): string
    {
        return '';
    }
}
