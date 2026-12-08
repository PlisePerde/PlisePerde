<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Concerns;

use App\Filament\Support\ChartPalette;
use Filament\Support\RawJs;
use Illuminate\Contracts\View\View;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;

/**
 * One series of named whole numbers drawn as a line, bar or doughnut: at most six categories (the rest is "other"), the palette
 * of {@see ChartPalette}, a text summary and a data table for screen readers, and the figures cached for a short time. Money is
 * kept in minor units and only divided in the browser (K-07). A failing query reports the error and shows the empty state.
 */
trait BuildsCategoryChart
{
    use FormatsChartValues;

    private bool $queryFailed = false;

    /**
     * @return 'line'|'bar'|'doughnut'
     */
    abstract protected function chartType(): string;

    /**
     * The label of the single series (what the numbers count).
     */
    abstract protected function seriesLabel(): string;

    /**
     * Name => whole number, in the order to draw (largest first for bars and doughnuts, oldest first for lines).
     *
     * @return array<string, int>
     */
    abstract protected function categories(): array;

    /**
     * Distinguishes cached figures of the same widget (period, language filter).
     */
    protected function cacheVariant(): string
    {
        return '';
    }

    protected function horizontal(): bool
    {
        return false;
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
     * @return array<string, int>
     */
    protected function figures(): array
    {
        try {
            return Cache::remember(
                implode(':', ['chart', static::class, app()->getLocale(), $this->cacheVariant()]),
                $this->cacheSeconds(),
                fn (): array => $this->categories(),
            );
        } catch (QueryException $exception) {
            report($exception);
            $this->queryFailed = true;

            return [];
        }
    }

    /**
     * The categories as drawn: a doughnut keeps its largest five and sums the rest into one gray "other"; lines and bars draw what the widget gives.
     *
     * @return array<string, int>
     */
    protected function drawn(): array
    {
        $figures = $this->figures();

        if ($this->chartType() !== 'doughnut' || count($figures) <= ChartPalette::MAX_CATEGORIES) {
            return $figures;
        }

        $kept = array_slice($figures, 0, ChartPalette::MAX_CATEGORIES - 1, true);
        $kept[(string) __('admin_reports.chart.other')] = array_sum(array_slice($figures, ChartPalette::MAX_CATEGORIES - 1));

        return $kept;
    }

    /**
     * @return array<string, mixed>
     */
    protected function getData(): array
    {
        $drawn = $this->drawn();

        if ($drawn === []) {
            return [];
        }

        $count = count($drawn);
        $dataset = ['label' => $this->seriesLabel(), 'data' => array_values($drawn)];

        if ($this->chartType() === 'doughnut') {
            $dataset['backgroundColor'] = array_map(static fn (int $index): string => $index === ChartPalette::MAX_CATEGORIES - 1 && $count > ChartPalette::MAX_CATEGORIES - 1 ? ChartPalette::other() : ChartPalette::at($index), array_keys(array_values($drawn)));
            $dataset['borderColor'] = ChartPalette::separator();
            $dataset['borderWidth'] = 2;
        } else {
            $dataset['backgroundColor'] = ChartPalette::first();
            $dataset['borderColor'] = ChartPalette::first();
        }

        return ['datasets' => [$dataset], 'labels' => array_keys($drawn)];
    }

    public function getDescription(): ?string
    {
        $figures = $this->figures();

        // A chart of zeros shows the empty state, so it gets no caption either.
        if ($figures === [] || max($figures) === 0) {
            return null;
        }

        return $this->summary($figures);
    }

    /**
     * The one-sentence reading of the figures, for the caption under the heading.
     *
     * @param  non-empty-array<string, int>  $figures
     */
    protected function summary(array $figures): string
    {
        // The highest figure, not the first: a trend lists its days oldest first.
        $top = array_keys($figures, max($figures), true)[0];

        return (string) __('admin_reports.chart.summary', [
            'series' => $this->seriesLabel(),
            'total' => $this->formatted(array_sum($figures)),
            'top' => $top,
            'top_value' => $this->formatted($figures[$top]),
        ]);
    }

    /**
     * The plotted figures as a table, for readers who cannot see the canvas.
     */
    public function getChartAssistiveContent(): View
    {
        return view('filament.widgets.category-chart-assistive', [
            'caption' => $this->getHeading(),
            'seriesLabel' => $this->seriesLabel(),
            'rows' => array_map(fn (int $value): string => $this->formatted($value), $this->drawn()),
        ]);
    }

    /**
     * @return array<string, mixed>|RawJs|null
     */
    protected function getOptions(): array|RawJs|null
    {
        return $this->chartOptions($this->chartType(), $this->horizontal(), false);
    }

    protected function failed(): bool
    {
        return $this->queryFailed;
    }
}
