<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Support\DashboardLanding;
use App\Filament\Support\ReportPeriodFilters;
use App\Filament\Widgets\Dashboard\AbandonedCartRecoveryWidget;
use App\Filament\Widgets\Dashboard\DeliveryPerformanceWidget;
use App\Filament\Widgets\Dashboard\NewCustomersChartWidget;
use App\Filament\Widgets\Dashboard\OrderStatusChartWidget;
use App\Filament\Widgets\Dashboard\SalesTrendChartWidget;
use App\Filament\Widgets\Dashboard\Support\DashboardCategoryChart;
use App\Services\Localization\ShopClock;
use Filament\Forms\Components\DatePicker;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Widgets\Widget;
use Filament\Widgets\WidgetConfiguration;

/**
 * Control panel (docs/06-panels/blueprints/admin-dashboard-widgets.md §5): a date range at the top that the trend chart and the
 * abandoned-cart figures follow; every other widget shows the state of the shop right now.
 */
final class Dashboard extends BaseDashboard
{
    use HasFiltersForm;

    /**
     * The widgets that follow the date range; a viewer who sees none of them gets neither the filter form nor its note
     * (DashboardPageTest keeps this list equal to the widgets that read the page filters).
     *
     * @var list<class-string<Widget>>
     */
    public const array FILTERED_WIDGETS = [SalesTrendChartWidget::class, DeliveryPerformanceWidget::class, AbandonedCartRecoveryWidget::class, OrderStatusChartWidget::class, NewCustomersChartWidget::class];

    /**
     * The range always starts at the default: a remembered old range would show last month's numbers without anyone noticing.
     */
    public function persistsFiltersInSession(): bool
    {
        return false;
    }

    /**
     * A role with no widget to see (the installer) is sent on to its own first screen instead of an empty page (S-AD-03).
     */
    public function mount(): void
    {
        $landing = app(DashboardLanding::class)->redirectUrl($this->getWidgets());

        if ($landing !== null) {
            $this->redirect($landing);
        }
    }

    public function getTitle(): string
    {
        return __('admin.navigation.dashboard');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.navigation.dashboard');
    }

    public function filtersForm(Schema $schema): Schema
    {
        $today = app(ShopClock::class)->now();

        return $schema->components([
            Section::make()
                ->visible(static fn (): bool => self::hasFilteredWidget())
                ->description(__('admin_dashboard.filter_note'))
                ->schema([
                    DatePicker::make('from')
                        ->label(__('admin_dashboard.from'))
                        ->native(false)
                        ->required()
                        ->live()
                        ->maxDate($today)
                        ->helperText(ReportPeriodFilters::clippedNote(...))
                        ->default($today->subDays(config()->integer('dashboard.default_range_days') - 1)->toDateString()),
                    DatePicker::make('to')
                        ->label(__('admin_dashboard.to'))
                        ->native(false)
                        ->required()
                        ->live()
                        ->afterOrEqual('from')
                        ->maxDate($today)
                        ->default($today->toDateString()),
                ])
                ->columns(2)
                ->columnSpanFull(),
        ]);
    }

    private static function hasFilteredWidget(): bool
    {
        return array_any(self::FILTERED_WIDGETS, static fn (string $widget): bool => $widget::canView());
    }

    /**
     * The page is two tabs so it stays readable: the state of the shop right now (figures, queues, warnings), and the small charts.
     * Both tabs hold the same widgets as before; a tab with nothing the viewer may see is not drawn, and the charts of a tab that
     * was never opened are not loaded (a hidden widget never scrolls into view).
     */
    public function getWidgetsContentComponent(): Tabs
    {
        return Tabs::make('dashboardTabs')->contained(false)->tabs([
            Tab::make(__('admin_dashboard.tabs.overview'))->schema(fn (): array => [$this->widgetGrid(false)]),
            Tab::make(__('admin_dashboard.tabs.charts'))->schema(fn (): array => [$this->widgetGrid(true)])
                ->visible(fn (): bool => $this->chartWidgets(true) !== []),
        ]);
    }

    private function widgetGrid(bool $charts): Grid
    {
        return Grid::make($this->getColumns())->schema(fn (): array => $this->getWidgetsSchemaComponents($this->chartWidgets($charts)));
    }

    /**
     * The small charts of the control panel, or every other widget; only widgets the viewer may see.
     *
     * @return array<class-string<Widget>|WidgetConfiguration>
     */
    private function chartWidgets(bool $charts): array
    {
        return array_values(array_filter($this->getWidgets(), static function (string|WidgetConfiguration $widget) use ($charts): bool {
            $class = $widget instanceof WidgetConfiguration ? $widget->widget : $widget;

            return is_subclass_of($class, DashboardCategoryChart::class) === $charts && $class::canView();
        }));
    }

    /**
     * @return array{md: int, xl: int}
     */
    public function getColumns(): array
    {
        return ['md' => 2, 'xl' => 4];
    }
}
