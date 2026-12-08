<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Enums\SalesDateBasis;
use App\Filament\Pages\Concerns\HasReportFilters;
use App\Filament\Support\ReportPeriodFilters;
use App\Filament\Widgets\Reports\SalesDailyChartWidget;
use App\Filament\Widgets\Reports\SalesDailyTableWidget;
use App\Filament\Widgets\Reports\SalesPaymentChartWidget;
use App\Filament\Widgets\Reports\SalesPaymentTableWidget;
use App\Filament\Widgets\Reports\SalesProductsTableWidget;
use App\Filament\Widgets\Reports\SalesStatsWidget;
use App\Filament\Widgets\Reports\SalesStatusChartWidget;
use App\Filament\Widgets\Reports\SalesStatusTableWidget;
use App\Filament\Widgets\Reports\SalesTopProductsChartWidget;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\ToggleButtons;
use Filament\Pages\Page;
use Filament\Schemas\Components\Component;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

/**
 * Sales figures for a date range (docs/06-panels/admin-map.md §2.8 `sales-report`). Read only; the figures are widgets that
 * read the page's date filter. The roles that may see reports hold the `ViewAny:SalesReport` permission (roles-permissions.md §3.1).
 */
final class SalesReport extends Page
{
    use HasReportFilters {
        defaultReportFilters as private periodDefaults;
    }

    #[\Override]
    protected static ?string $slug = 'sales-report';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->can('ViewAny:SalesReport');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.sales_report.title');
    }

    public function getTitle(): string
    {
        return __('admin.sales_report.title');
    }

    /**
     * @return array<string, mixed>
     */
    protected function defaultReportFilters(): array
    {
        return [...$this->periodDefaults(), 'basis' => SalesDateBasis::OrderDate->value];
    }

    /**
     * @return list<Component>
     */
    protected function reportFilterFields(): array
    {
        return [
            ToggleButtons::make('basis')->label(__('order_ops.reports.basis'))->inline()->live()->required()->columnSpanFull()
                ->options([SalesDateBasis::OrderDate->value => __('order_ops.reports.bases.order'), SalesDateBasis::PaymentApproval->value => __('order_ops.reports.bases.payment')]),
            ...ReportPeriodFilters::schema(),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [Action::make('accounting')->label(__('order_ops.reports.accounting'))->color('gray')->visible(static fn (): bool => AccountingExport::canAccess())->url(static fn (): string => AccountingExport::getUrl())];
    }

    /**
     * @return array<class-string>
     */
    protected function getHeaderWidgets(): array
    {
        return [SalesStatsWidget::class, SalesDailyChartWidget::class];
    }

    /**
     * @return array<class-string>
     */
    protected function getFooterWidgets(): array
    {
        return [SalesStatusChartWidget::class, SalesPaymentChartWidget::class, SalesTopProductsChartWidget::class, SalesStatusTableWidget::class, SalesDailyTableWidget::class, SalesProductsTableWidget::class, SalesPaymentTableWidget::class];
    }
}
