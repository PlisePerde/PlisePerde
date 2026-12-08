<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Reports;

use App\Filament\Pages\AbandonedCartReport;
use App\Filament\Widgets\Reports\Support\ReportTableWidget;
use App\Services\Reports\AbandonedCartReport as AbandonedCartReportData;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Why reminders were not sent (no consent, blocked address, daily cap), with the number of skipped runs.
 */
final class AbandonedSkipReasonTableWidget extends ReportTableWidget
{
    #[\Override]
    protected int|string|array $columnSpan = 1;

    protected static function reportPage(): string
    {
        return AbandonedCartReport::class;
    }

    public function table(Table $table): Table
    {
        return $this->base($table, __('admin_reports.abandoned.skipped'))
            ->records(fn (): array => $this->rows())
            ->columns([
                TextColumn::make('reason')->label(__('admin_reports.abandoned.reason')),
                TextColumn::make('count')->label(__('admin_reports.common.count'))->alignEnd(),
            ]);
    }

    /**
     * @return array<array-key, array<string, mixed>> keyed by the skip reason
     */
    private function rows(): array
    {
        $report = $this->report(AbandonedCartReportData::class);
        /** @var array<string, int> $skipped */
        $skipped = is_array($report) ? $report['skipped'] : [];

        return collect($skipped)->map(static fn (int $count, string $reason): array => ['reason' => (string) __('admin_reports.abandoned.reasons.'.$reason), 'count' => $count])->all();
    }
}
