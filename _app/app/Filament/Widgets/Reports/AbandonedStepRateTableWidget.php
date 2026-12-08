<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Reports;

use App\Filament\Pages\AbandonedCartReport;
use App\Filament\Widgets\Reports\Support\ReportTableWidget;
use App\Services\Reports\AbandonedCartReport as AbandonedCartReportData;
use App\Services\Reports\ShareOfTotal;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Share of the started checkouts that stopped at each step (OTM-40).
 */
final class AbandonedStepRateTableWidget extends ReportTableWidget
{
    #[\Override]
    protected int|string|array $columnSpan = 1;

    protected static function reportPage(): string
    {
        return AbandonedCartReport::class;
    }

    public function table(Table $table): Table
    {
        return $this->base($table, __('admin_reports.abandoned.step_rates'))
            ->records(fn (): array => $this->rows())
            ->columns([
                TextColumn::make('step')->label(__('admin_reports.abandoned.by_step')),
                TextColumn::make('count')->label(__('admin_reports.common.count'))->alignEnd(),
                TextColumn::make('rate')->label(__('admin_reports.abandoned.share'))->alignEnd(),
            ]);
    }

    /**
     * @return array<string, array{step: string, count: int, rate: string}>
     */
    private function rows(): array
    {
        $report = $this->report(AbandonedCartReportData::class);

        if (! is_array($report) || $report['started'] === 0) {
            return [];
        }

        $started = (int) $report['started'];
        /** @var array<string, int> $steps */
        $steps = $report['by_step'];

        return collect($steps)->map(static fn (int $count, string $step): array => ['step' => (string) __('admin_reports.abandoned.steps.'.$step), 'count' => $count, 'rate' => ShareOfTotal::percent($count, $started)])->all();
    }
}
