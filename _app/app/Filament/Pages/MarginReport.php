<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Pages\Concerns\HasReportFilters;
use App\Filament\Support\CsvDownload;
use App\Filament\Widgets\Reports\MarginCostSaleChartWidget;
use App\Filament\Widgets\Reports\MarginOrdersTableWidget;
use App\Filament\Widgets\Reports\MarginProductsChartWidget;
use App\Filament\Widgets\Reports\MarginProductsTableWidget;
use App\Filament\Widgets\Reports\MarginStatsWidget;
use App\Filament\Widgets\Reports\MarginTrendChartWidget;
use App\Models\User;
use App\Services\Regions\BaseCurrency;
use App\Services\Reports\CsvFile;
use App\Services\Reports\MarginReport as MarginReportData;
use App\Services\Reports\ReportPeriod;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Material cost and margin of sold orders (docs/06-panels/admin-map.md §2.8 `margin-report`). Costs are sensitive: it needs
 * the `view_costs` permission as well as report access (roles-permissions.md §3.1).
 */
final class MarginReport extends Page
{
    use HasReportFilters;

    #[\Override]
    protected static ?string $slug = 'margin-report';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedScale;

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->can('view_costs') && $user->can('ViewAny:MarginReport');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.margin_report.title');
    }

    public function getTitle(): string
    {
        return __('admin.margin_report.title');
    }

    /**
     * The lines of the chosen days as a file, for those who may see costs and take data out (CD-04).
     *
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        $may = static fn (): bool => self::canAccess() && (bool) Auth::user()?->can('export_data');

        return [Action::make('exportMargin')->label(__('order_ops.stock.export'))->color('gray')->visible($may)
            ->action(function () use ($may): ?StreamedResponse {
                abort_unless($may(), 403);
                $period = ReportPeriod::of((array) $this->filters);

                if ($period === null) {
                    return null;
                }

                $currency = app(BaseCurrency::class)->code();
                $rows = array_map(static fn (array $line): array => [$line['number'], $line['line_no'], $line['product'], CsvFile::amount($line['revenue_minor']), $line['cost_minor'] === null ? '' : CsvFile::amount($line['cost_minor']), $line['estimated'] ? (string) __('admin_reports.margin.estimated') : ''], app(MarginReportData::class)->between(...$period)['lines']);

                return CsvDownload::make('margin-report.csv', 'margin_report_exported', array_map(static fn (string $column): string => (string) __('admin_reports.margin.csv.'.$column, ['currency' => $currency]), ['order_number', 'line', 'product', 'revenue', 'material_cost', 'note']), $rows);
            })];
    }

    /**
     * @return array<class-string>
     */
    protected function getHeaderWidgets(): array
    {
        return [MarginStatsWidget::class, MarginTrendChartWidget::class, MarginProductsChartWidget::class, MarginCostSaleChartWidget::class];
    }

    /**
     * @return array<class-string>
     */
    protected function getFooterWidgets(): array
    {
        return [MarginProductsTableWidget::class, MarginOrdersTableWidget::class];
    }
}
