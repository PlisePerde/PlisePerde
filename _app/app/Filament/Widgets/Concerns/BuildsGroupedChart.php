<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Concerns;

use App\Filament\Support\ChartPalette;
use Filament\Support\RawJs;
use Illuminate\Contracts\View\View;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;

/**
 * Several series of named whole numbers side by side (grouped bars, or lines over the same days): at most six series in the
 * palette of {@see ChartPalette}, a text summary and a data table for screen readers, the figures cached for a short time.
 * Every series shares one unit (a count, or money of one currency); a missing figure is null and drawn as a gap.
 */
trait BuildsGroupedChart
{
    use FormatsChartValues;

    private bool $queryFailed = false;

    /**
     * @return 'line'|'bar'
     */
    abstract protected function chartType(): string;

    /**
     * Series label => (category => whole number or null), the categories in the order to draw.
     *
     * @return array<string, array<string, int|null>>
     */
    abstract protected function groups(): array;

    /**
     * Distinguishes cached figures of the same widget (period, filter).
     */
    protected function cacheVariant(): string
    {
        return '';
    }

    protected function cacheSeconds(): int
    {
        return config()->integer('dashboard.cache_seconds.chart');
    }

    protected function getType(): string
    {
        return $this->chartType();
    }

    /**
     * @return array<string, array<string, int|null>>
     */
    protected function figures(): array
    {
        try {
            $figures = Cache::remember(
                implode(':', ['chart', static::class, app()->getLocale(), $this->cacheVariant()]),
                $this->cacheSeconds(),
                fn (): array => $this->groups(),
            );
        } catch (QueryException $exception) {
            report($exception);
            $this->queryFailed = true;

            return [];
        }

        return array_slice($figures, 0, ChartPalette::MAX_CATEGORIES, true);
    }

    /**
     * @return array<string, mixed>
     */
    protected function getData(): array
    {
        $figures = $this->figures();

        if ($figures === []) {
            return [];
        }

        $labels = [];

        foreach ($figures as $series) {
            $labels = [...$labels, ...array_keys($series)];
        }

        $labels = array_values(array_unique($labels));
        $datasets = [];
        $index = 0;

        foreach ($figures as $label => $series) {
            $color = ChartPalette::at($index++);
            $datasets[] = ['label' => $label, 'data' => array_map(static fn (string $category): ?int => $series[$category] ?? null, $labels), 'backgroundColor' => $color, 'borderColor' => $color];
        }

        return ['datasets' => $datasets, 'labels' => $labels];
    }

    public function getDescription(): ?string
    {
        $figures = $this->figures();

        if ($figures === [] || max(array_map(static fn (array $series): int => (int) max([0, ...$series]), $figures)) === 0) {
            return null;
        }

        $parts = [];

        foreach ($figures as $label => $series) {
            $parts[] = $label.': '.$this->formatted((int) array_sum($series));
        }

        return (string) __('admin_reports.chart.grouped_summary', ['totals' => implode(', ', $parts)]);
    }

    /**
     * The plotted figures as a table, for readers who cannot see the canvas.
     */
    public function getChartAssistiveContent(): View
    {
        $figures = $this->figures();
        $rows = [];

        foreach ($figures as $label => $series) {
            foreach ($series as $category => $value) {
                $rows[$category][$label] = $value === null ? '—' : $this->formatted($value);
            }
        }

        return view('filament.widgets.grouped-chart-assistive', ['caption' => $this->getHeading(), 'series' => array_keys($figures), 'rows' => $rows]);
    }

    /**
     * @return array<string, mixed>|RawJs|null
     */
    protected function getOptions(): array|RawJs|null
    {
        return $this->chartOptions($this->chartType(), false, true);
    }

    protected function failed(): bool
    {
        return $this->queryFailed;
    }
}
