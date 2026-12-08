<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Dashboard;

use App\Filament\Widgets\Concerns\HandlesBlankChart;
use App\Filament\Widgets\Dashboard\Concerns\ResolvesDashboardPeriod;
use App\Filament\Widgets\DashboardWidgetAccess;
use App\Services\Localization\MoneyFormatter;
use App\Services\Regions\BaseCurrency;
use App\Services\Reports\DashboardSalesFigures;
use Carbon\CarbonImmutable;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;
use Illuminate\Contracts\View\View;
use Illuminate\Database\QueryException;

/**
 * Daily turnover and order count of the chosen range, base currency only (admin-dashboard-widgets.md §6.2). Chart.js wants numbers,
 * so the turnover series is the integer amount in minor units; the axis and the tooltip divide it for display only (K-07, ADR-0178).
 */
final class SalesTrendChartWidget extends ChartWidget
{
    use HandlesBlankChart;
    use ResolvesDashboardPeriod;

    private bool $queryFailed = false;

    #[\Override]
    protected static ?int $sort = 2;

    #[\Override]
    protected int|string|array $columnSpan = 'full';

    #[\Override]
    protected ?string $pollingInterval = '60s.visible';

    public static function canView(): bool
    {
        return DashboardWidgetAccess::allows('View:SalesTrendChartWidget', 'view_prices');
    }

    public function getHeading(): string
    {
        return __('admin_dashboard.trend.heading');
    }

    #[Unexposed]
    public function getEmptyStateHeading(): string
    {
        return $this->queryFailed ? (string) __('admin_dashboard.failure.heading') : (string) __('admin_dashboard.trend.empty');
    }

    public function getDescription(): string
    {
        $report = $this->totals();
        $summary = $this->currency().' · '.__('order_ops.trend.summary', ['count' => $report['count'], 'total' => $this->money($report['total_minor'])]);
        $others = array_values(array_diff($this->soldCurrencies(), [$this->currency()]));

        // Sales in another currency are never added to this figure; the reader is told they exist (D-11).
        return $others === [] ? $summary : $summary.' '.__('order_ops.trend.other_currencies', ['currencies' => implode(', ', $others)]);
    }

    /**
     * @return array<string, string>|null a choice only when more than one currency was sold in the range
     */
    protected function getFilters(): ?array
    {
        $currencies = $this->soldCurrencies();

        return count($currencies) > 1 ? array_combine($currencies, $currencies) : null;
    }

    private function currency(): string
    {
        return $this->filter !== null && in_array($this->filter, $this->soldCurrencies(), true) ? $this->filter : app(BaseCurrency::class)->code();
    }

    /**
     * @return list<string> the base currency and every other currency sold in the range
     */
    private function soldCurrencies(): array
    {
        [$from, $to] = $this->period();

        return array_values(array_unique([app(BaseCurrency::class)->code(), ...array_map(strval(...), array_keys($this->figures($from, $to)['currencies']))]));
    }

    /**
     * The plotted days as a table, for readers who cannot see the canvas.
     */
    public function getChartAssistiveContent(): View
    {
        $series = $this->series();

        return view('filament.widgets.sales-trend-assistive', [
            'caption' => $this->getHeading(),
            'rows' => array_map(fn (string $day, int $turnover, int $orders): array => ['day' => $day, 'turnover' => $this->money($turnover), 'orders' => $orders], $series['labels'], $series['turnover'], $series['orders']),
        ]);
    }

    /**
     * @return array{count: int, total_minor: int}
     */
    private function totals(): array
    {
        $series = $this->series();

        return ['count' => array_sum($series['orders']), 'total_minor' => array_sum($series['turnover'])];
    }

    private function money(int $minor): string
    {
        return app(MoneyFormatter::class)->formatMinor($minor, $this->currency(), app()->getLocale());
    }

    protected function getType(): string
    {
        return 'line';
    }

    /**
     * @return array{labels: list<string>, datasets: list<array<string, mixed>>}
     */
    protected function getData(): array
    {
        $series = $this->series();

        return [
            'labels' => $series['labels'],
            'datasets' => [
                ['label' => __('admin_dashboard.trend.turnover'), 'data' => $series['turnover'], 'yAxisID' => 'y', 'tension' => 0.2],
                ['label' => __('admin_dashboard.trend.orders'), 'data' => $series['orders'], 'yAxisID' => 'y1', 'tension' => 0.2],
            ],
        ];
    }

    protected function getOptions(): RawJs
    {
        $exponent = app(BaseCurrency::class)->exponentOf($this->currency());
        $divisor = 10 ** $exponent;
        // Single quotes: the options are printed inside a double-quoted HTML attribute.
        $locale = "'".preg_replace('/[^A-Za-z-]/', '', str_replace('_', '-', app()->getLocale()))."'";

        return RawJs::make(<<<JS
        {
            scales: {
                y: { position: 'left', beginAtZero: true, min: 0, ticks: { callback: (value) => (value / {$divisor}).toLocaleString({$locale}) } },
                y1: { position: 'right', beginAtZero: true, min: 0, grid: { drawOnChartArea: false }, ticks: { precision: 0 } },
            },
            plugins: {
                tooltip: {
                    callbacks: {
                        label: (context) => context.dataset.yAxisID === 'y'
                            ? context.dataset.label + ': ' + (context.parsed.y / {$divisor}).toLocaleString({$locale}, { minimumFractionDigits: {$exponent}, maximumFractionDigits: {$exponent} })
                            : context.dataset.label + ': ' + context.parsed.y,
                    },
                },
            },
        }
        JS);
    }

    /**
     * The sales figures of the range; a failed query is reported and leaves the chart empty with the failure text instead of breaking the dashboard.
     *
     * @return array{currencies: array<string, array{daily: array<string, array{count: int, total_minor: int}>}>}
     */
    private function figures(CarbonImmutable $from, CarbonImmutable $to): array
    {
        try {
            return app(DashboardSalesFigures::class)->between($from, $to);
        } catch (QueryException $exception) {
            report($exception);
            $this->queryFailed = true;

            return ['currencies' => []];
        }
    }

    /**
     * @return array{labels: list<string>, turnover: list<int>, orders: list<int>}
     */
    private function series(): array
    {
        [$from, $to] = $this->period();
        $report = $this->figures($from, $to);
        $daily = $report['currencies'][$this->currency()]['daily'] ?? [];
        $labels = [];
        $turnover = [];
        $orders = [];

        for ($day = $from; $day->lte($to); $day = $day->addDay()) {
            $labels[] = $day->format(config()->string('regional.day_month_format'));
            $turnover[] = $daily[$day->toDateString()]['total_minor'] ?? 0;
            $orders[] = $daily[$day->toDateString()]['count'] ?? 0;
        }

        return ['labels' => $labels, 'turnover' => $turnover, 'orders' => $orders];
    }
}
