<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Reports;

use App\Filament\Pages\SalesReport;
use App\Filament\Widgets\Reports\Support\ReportChartWidget;
use App\Services\Localization\MoneyFormatter;
use App\Services\Regions\BaseCurrency;
use Filament\Support\RawJs;
use Illuminate\Contracts\View\View;

/**
 * Revenue and order count per day: per currency one revenue line (left axis) and one dashed order line (right axis). The series are
 * whole numbers (no floats, K-07); only the tooltip and the left axis divide money by the currency's own decimal places in the browser.
 */
final class SalesDailyChartWidget extends ReportChartWidget
{
    protected static function reportPage(): string
    {
        return SalesReport::class;
    }

    public function getHeading(): string
    {
        return __('admin_reports.sales.chart_heading');
    }

    protected function getType(): string
    {
        return 'line';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getData(): array
    {
        $report = $this->salesReport();
        $currencies = is_array($report) ? $report['currencies'] : [];
        $days = [];

        foreach ($currencies as $entry) {
            $days = [...$days, ...array_keys($entry['daily'])];
        }

        /** @var list<string> $days */
        $days = array_values(array_unique($days));
        sort($days);

        if ($days === []) {
            return [];
        }

        $datasets = [];
        $baseCurrency = app(BaseCurrency::class);

        foreach ($currencies as $currency => $entry) {
            $datasets[] = [
                'label' => $currency,
                'data' => array_map(static fn (string $day): int => $entry['daily'][$day]['total_minor'] ?? 0, $days),
                'yAxisID' => 'y',
                'exponent' => $baseCurrency->exponentOf((string) $currency),
            ];
            $datasets[] = [
                'label' => $currency.' · '.__('admin_reports.sales.chart_orders'),
                'data' => array_map(static fn (string $day): int => $entry['daily'][$day]['count'] ?? 0, $days),
                'yAxisID' => 'y1',
                'borderDash' => [4, 4],
            ];
        }

        return ['datasets' => $datasets, 'labels' => $days];
    }

    /**
     * The turnover per currency and the order count over the range, in one sentence.
     */
    public function getDescription(): ?string
    {
        $parts = [];

        foreach ($this->figures() as $label => $days) {
            $parts[] = $label.': '.$this->formatTotal($label, array_sum($days));
        }

        return $parts === [] ? null : (string) __('admin_reports.chart.grouped_summary', ['totals' => implode(', ', $parts)]);
    }

    /**
     * The plotted figures as a table, for readers who cannot see the canvas.
     */
    public function getChartAssistiveContent(): View
    {
        $figures = $this->figures();
        $rows = [];

        foreach ($figures as $label => $days) {
            foreach ($days as $day => $value) {
                $rows[date(config()->string('regional.date_format'), (int) strtotime((string) $day))][$label] = $this->formatTotal($label, $value);
            }
        }

        return view('filament.widgets.grouped-chart-assistive', ['caption' => $this->getHeading(), 'series' => array_keys($figures), 'rows' => $rows]);
    }

    /**
     * Series label => (day => whole number), from the plotted datasets.
     *
     * @return array<string, array<string, int>>
     */
    private function figures(): array
    {
        $data = $this->getData();
        $figures = [];

        foreach ($data['datasets'] ?? [] as $dataset) {
            $figures[(string) $dataset['label']] = array_combine($data['labels'], $dataset['data']);
        }

        return $figures;
    }

    private function formatTotal(string $label, int $value): string
    {
        $isRevenue = preg_match('/^[A-Z]{3}$/', $label) === 1;

        return $isRevenue ? app(MoneyFormatter::class)->formatMinor($value, $label, app()->getLocale()) : (string) $value;
    }

    protected function getOptions(): RawJs
    {
        return RawJs::make(<<<'JS'
        {
            plugins: { tooltip: { callbacks: { label: (context) => context.dataset.yAxisID === 'y1' ? context.dataset.label + ': ' + context.parsed.y : context.dataset.label + ': ' + (context.parsed.y / Math.pow(10, context.dataset.exponent)).toLocaleString(document.documentElement.lang, { minimumFractionDigits: context.dataset.exponent }) } } },
            scales: {
                y: { position: 'left', beginAtZero: true, min: 0, ticks: { callback: function (value) { return (value / Math.pow(10, this.chart.data.datasets[0]?.exponent ?? 0)).toLocaleString(document.documentElement.lang); } } },
                y1: { position: 'right', beginAtZero: true, min: 0, grid: { drawOnChartArea: false }, ticks: { precision: 0 } },
            },
        }
        JS);
    }
}
