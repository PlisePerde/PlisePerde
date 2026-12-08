<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Reports\Support;

use App\Filament\Widgets\Concerns\HandlesBlankChart;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;

/**
 * A chart of a report page: whole numbers only (money stays in minor units), no polling.
 */
abstract class ReportChartWidget extends ChartWidget
{
    use HandlesBlankChart;
    use ReadsReportPeriod;

    #[\Override]
    protected ?string $pollingInterval = null;

    #[\Override]
    protected ?string $maxHeight = '280px';

    #[\Override]
    protected int|string|array $columnSpan = 'full';

    #[Unexposed]
    public function getEmptyStateHeading(): string
    {
        return __('admin_reports.common.empty');
    }

    /**
     * @return array<string, mixed>|RawJs|null
     */
    protected function getOptions(): array|RawJs|null
    {
        return ['scales' => ['y' => ['beginAtZero' => true, 'min' => 0, 'ticks' => ['precision' => 0]]]];
    }
}
