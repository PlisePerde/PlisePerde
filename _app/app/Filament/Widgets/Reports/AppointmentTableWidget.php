<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Reports;

use App\Filament\Pages\AppointmentReport;
use App\Filament\Resources\Appointments\AppointmentResource;
use App\Filament\Widgets\Reports\Support\ReportTableWidget;
use App\Services\Localization\MoneyFormatter;
use App\Services\Reports\AppointmentReport as AppointmentReportData;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * One row per appointment kind: how many were requested, held, missed or cancelled, how they ended and the conversion.
 */
final class AppointmentTableWidget extends ReportTableWidget
{
    protected static function reportPage(): string
    {
        return AppointmentReport::class;
    }

    public function table(Table $table): Table
    {
        return $this->base($table, __('admin_reports.appointments.table_heading'))
            ->records(fn (): array => $this->rows())
            ->columns([
                TextColumn::make('kind')->label(__('admin_reports.appointments.kind'))->url(static fn (array $record): ?string => AppointmentResource::canViewAny() ? AppointmentResource::getUrl('index', ['activeTab' => 'all', 'filters' => ['kind' => ['value' => $record['key']]]]) : null),
                ...array_map(
                    static fn (string $column): TextColumn => TextColumn::make($column)->label(__('admin_reports.appointments.'.$column))->alignEnd(),
                    ['requested', 'completed', 'no_show', 'cancelled', 'open', 'order_placed', 'no_sale', 'conversion'],
                ),
            ]);
    }

    /**
     * @return array<array-key, array<string, mixed>> keyed by the appointment kind
     */
    private function rows(): array
    {
        $report = $this->report(AppointmentReportData::class);

        return collect(is_array($report) ? $report : [])->mapWithKeys(static fn (array $row): array => [$row['kind'] => [
            'key' => $row['kind'],
            'kind' => (string) __('admin_reports.appointments.kinds.'.$row['kind']),
            'requested' => $row['requested'], 'completed' => $row['completed'], 'no_show' => $row['no_show'], 'cancelled' => $row['cancelled'], 'open' => $row['open'],
            'order_placed' => $row['order_placed'], 'no_sale' => $row['no_sale'],
            'conversion' => $row['conversion_percent'] === null ? '—' : app(MoneyFormatter::class)->percent($row['conversion_percent'] * 100, app()->getLocale()),
        ]])->all();
    }
}
