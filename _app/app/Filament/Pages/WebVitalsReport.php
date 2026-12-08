<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Pages\Concerns\HasReportFilters;
use App\Filament\Support\ReportPeriodFilters;
use App\Filament\Widgets\Reports\WebVitalsDeviceChartWidget;
use App\Filament\Widgets\Reports\WebVitalsDeviceTableWidget;
use App\Filament\Widgets\Reports\WebVitalsPageTypeChartWidget;
use App\Filament\Widgets\Reports\WebVitalsPageTypeTableWidget;
use App\Filament\Widgets\Reports\WebVitalsStatsWidget;
use App\Filament\Widgets\Reports\WebVitalsTrendChartWidget;
use App\Models\User;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Schemas\Components\Component;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

/**
 * What real visitors' browsers measured: LCP, INP and CLS of the picked period, by page type and device
 * (docs/06-panels/blueprints/admin-web-vitals.md). Read only; the samples carry no identifier.
 */
final class WebVitalsReport extends Page
{
    use HasReportFilters;

    #[\Override]
    protected static ?string $slug = 'web-vitals';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBolt;

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->can('ViewAny:WebVitalsReport');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin_reports.web_vitals.title');
    }

    public function getTitle(): string
    {
        return __('admin_reports.web_vitals.title');
    }

    /**
     * @return array<class-string>
     */
    protected function getHeaderWidgets(): array
    {
        return [WebVitalsStatsWidget::class, WebVitalsTrendChartWidget::class, WebVitalsDeviceChartWidget::class, WebVitalsPageTypeChartWidget::class];
    }

    /**
     * @return array<class-string>
     */
    protected function getFooterWidgets(): array
    {
        return [WebVitalsPageTypeTableWidget::class, WebVitalsDeviceTableWidget::class];
    }

    /**
     * @return array<string, mixed>
     */
    protected function defaultReportFilters(): array
    {
        return ReportPeriodFilters::defaultPeriod();
    }

    /**
     * @return list<Component>
     */
    protected function reportFilterFields(): array
    {
        return ReportPeriodFilters::schema();
    }
}
