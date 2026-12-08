<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Reports\Support;

use Filament\Widgets\StatsOverviewWidget;

/**
 * A stats row of a report page: history never changes, so it does not poll.
 */
abstract class ReportStatsWidget extends StatsOverviewWidget
{
    use ReadsReportPeriod;

    #[\Override]
    protected ?string $pollingInterval = null;
}
