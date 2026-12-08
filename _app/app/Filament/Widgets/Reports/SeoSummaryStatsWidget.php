<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Reports;

use App\Filament\Pages\SeoReport;
use App\Filament\Widgets\Reports\Support\ReadsSeoFindings;
use App\Filament\Widgets\Reports\Support\ReportStatsWidget;
use App\Services\Seo\SeoAudit;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * How many open findings the audit has, in how many of the problem lists, how many contents are affected, and how many
 * findings are marked as intended.
 */
final class SeoSummaryStatsWidget extends ReportStatsWidget
{
    use ReadsSeoFindings;

    protected static function reportPage(): string
    {
        return SeoReport::class;
    }

    protected function getColumns(): int
    {
        return 4;
    }

    /**
     * @return list<Stat>
     */
    protected function getStats(): array
    {
        $findings = $this->openFindings();

        return [
            Stat::make(__('admin_reports.seo.total'), count($findings)),
            Stat::make(__('admin_reports.seo.kinds'), count(array_unique(array_column($findings, 'problem'))).' / '.count(SeoAudit::PROBLEMS)),
            Stat::make(__('admin_reports.seo.affected'), count(array_unique(array_map(static fn (array $row): string => $row['locale'].'|'.$row['type'].'|'.$row['name'], $findings)))),
            Stat::make(__('content_followups.seo.acknowledged'), count($this->markedFindings()) - count($findings)),
        ];
    }
}
