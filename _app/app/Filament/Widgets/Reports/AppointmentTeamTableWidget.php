<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Reports;

use App\Filament\Pages\AppointmentReport;
use App\Filament\Resources\Appointments\AppointmentResource;
use App\Filament\Widgets\Reports\Support\ReportTableWidget;
use App\Services\Reports\AppointmentReport as AppointmentReportData;
use Carbon\CarbonImmutable;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * The visits of the range by team: requested and how they stand (CG-03).
 */
final class AppointmentTeamTableWidget extends ReportTableWidget
{
    protected static function reportPage(): string
    {
        return AppointmentReport::class;
    }

    public function table(Table $table): Table
    {
        return $this->base($table, __('order_ops.reports.visits.teams'))
            ->records(fn (): array => $this->rows())
            ->columns([
                TextColumn::make('name')->label(__('order_ops.reports.visits.team'))->url(static fn (array $record): ?string => $record['key'] !== null && AppointmentResource::canViewAny() ? AppointmentResource::getUrl('index', ['activeTab' => 'all', 'filters' => ['team' => ['value' => $record['key']]]]) : null),
                ...array_map(
                    static fn (string $column): TextColumn => TextColumn::make($column)->label(__('admin_reports.appointments.'.$column))->alignEnd(),
                    ['requested', 'completed', 'no_show', 'cancelled', 'open'],
                ),
            ]);
    }

    /**
     * @return array<array-key, array<string, mixed>>
     */
    private function rows(): array
    {
        $found = $this->remember(AppointmentReportData::class.':team', static fn (CarbonImmutable $from, CarbonImmutable $to): array => app(AppointmentReportData::class)->by('team', $from, $to));
        $rows = [];

        foreach ($found ?? [] as $index => $row) {
            $rows['team-'.$index] = ['name' => $row['name'] ?? (string) __('order_ops.reports.visits.unassigned_team')] + $row;
        }

        return $rows;
    }
}
