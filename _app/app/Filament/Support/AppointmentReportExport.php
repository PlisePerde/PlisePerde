<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Filament\Pages\AppointmentReport as AppointmentReportPage;
use App\Services\Reports\AppointmentReport;
use Filament\Actions\Action;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The appointment table of the chosen days as a file (CG-04).
 */
final class AppointmentReportExport
{
    public static function make(AppointmentReportPage $page): Action
    {
        $may = static fn (): bool => AppointmentReportPage::canAccess() && (bool) Auth::user()?->can('export_data');

        return Action::make('exportAppointments')->label(__('order_ops.stock.export'))->color('gray')->visible($may)
            ->action(static function () use ($page, $may): ?StreamedResponse {
                abort_unless($may(), 403);
                $period = $page->exportPeriod();

                if ($period === null) {
                    return null;
                }

                $columns = ['requested', 'completed', 'no_show', 'cancelled', 'open', 'order_placed', 'no_sale'];
                $rows = array_map(static fn (array $row): array => [(string) __('admin_reports.appointments.kinds.'.$row['kind']), ...array_map(static fn (string $column): int => (int) $row[$column], $columns)], app(AppointmentReport::class)->between(...$period));

                return CsvDownload::make('appointment-report.csv', 'appointment_report_exported', [(string) __('admin_reports.appointments.kind'), ...array_map(static fn (string $column): string => (string) __('admin_reports.appointments.'.$column), $columns)], $rows);
            });
    }
}
