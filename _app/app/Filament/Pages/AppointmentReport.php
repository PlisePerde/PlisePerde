<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Pages\Concerns\HasReportFilters;
use App\Filament\Support\AppointmentReportExport;
use App\Filament\Widgets\Reports\AppointmentChartWidget;
use App\Filament\Widgets\Reports\AppointmentProvinceChartWidget;
use App\Filament\Widgets\Reports\AppointmentProvinceTableWidget;
use App\Filament\Widgets\Reports\AppointmentStatsWidget;
use App\Filament\Widgets\Reports\AppointmentTableWidget;
use App\Filament\Widgets\Reports\AppointmentTeamChartWidget;
use App\Filament\Widgets\Reports\AppointmentTeamTableWidget;
use App\Models\User;
use App\Services\Reports\ReportPeriod;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

/**
 * Appointment results for a date range (docs/06-panels/admin-map.md `appointment-report`, HZM-30). Read only; the data call
 * checks the permission again because page visibility is not authorization.
 */
final class AppointmentReport extends Page
{
    use HasReportFilters;

    #[\Override]
    protected static ?string $slug = 'appointment-report';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPresentationChartBar;

    public function getSubheading(): string
    {
        return (string) __('order_ops.reports.visit_basis');
    }

    /**
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [AppointmentReportExport::make($this)];
    }

    /**
     * The days the filter form shows, for the export.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}|null
     */
    public function exportPeriod(): ?array
    {
        return ReportPeriod::of((array) $this->filters);
    }

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->can('ViewAny:AppointmentReport');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.appointment_report.title');
    }

    public function getTitle(): string
    {
        return __('admin.appointment_report.title');
    }

    /**
     * @return array<class-string>
     */
    protected function getHeaderWidgets(): array
    {
        return [AppointmentStatsWidget::class];
    }

    /**
     * @return array<class-string>
     */
    protected function getFooterWidgets(): array
    {
        return [AppointmentTableWidget::class, AppointmentTeamTableWidget::class, AppointmentProvinceTableWidget::class, AppointmentChartWidget::class, AppointmentProvinceChartWidget::class, AppointmentTeamChartWidget::class];
    }
}
