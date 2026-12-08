<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Concerns;

use App\Services\Localization\MoneyFormatter;
use App\Services\Regions\BaseCurrency;
use Filament\Support\RawJs;
use Illuminate\Support\Number;

/**
 * How the whole numbers of a chart are shown. Counts stay as they are; money in minor units and scaled numbers (a percentage kept
 * in basis points, a layout shift kept in thousandths) are only divided in the browser and in the text summaries, never stored as
 * floats (K-07).
 */
trait FormatsChartValues
{
    /**
     * The currency of the values when they are money in minor units; null for counts and scaled numbers.
     */
    protected function currencyCode(): ?string
    {
        return null;
    }

    /**
     * How many decimal places the stored whole number carries: the currency's own for money, the widget's own for a scaled number
     * (override), null for plain counts.
     */
    protected function decimals(): ?int
    {
        $currency = $this->currencyCode();

        return $currency === null ? null : app(BaseCurrency::class)->exponentOf($currency);
    }

    protected function formatted(int $value): string
    {
        $currency = $this->currencyCode();

        if ($currency !== null) {
            return app(MoneyFormatter::class)->formatMinor($value, $currency, app()->getLocale());
        }

        $decimals = $this->decimals();

        return $decimals === null
            ? (string) Number::format($value, locale: app()->getLocale())
            : (string) Number::format($value / (10 ** $decimals), $decimals, locale: app()->getLocale());
    }

    /**
     * The Chart.js options of a chart of whole numbers: axes start at zero, the value axis and tooltip divide scaled numbers back.
     *
     * @param  'line'|'bar'|'doughnut'  $type
     * @return array<string, mixed>|RawJs
     */
    protected function chartOptions(string $type, bool $horizontal, bool $legend): array|RawJs
    {
        $decimals = $this->decimals();
        $showLegend = $type === 'doughnut' || $legend;

        if ($decimals === null) {
            return $this->countOptions($type, $horizontal, $showLegend);
        }

        $divisor = 10 ** $decimals;
        // Single quotes: the options are printed inside a double-quoted HTML attribute.
        $locale = "'".preg_replace('/[^A-Za-z-]/', '', str_replace('_', '-', app()->getLocale()))."'";
        $fraction = "minimumFractionDigits: {$decimals}, maximumFractionDigits: {$decimals}";
        $legendOption = $showLegend ? "legend: { position: 'bottom' }," : 'legend: { display: false },';

        if ($type === 'doughnut') {
            return RawJs::make("{ plugins: { {$legendOption} tooltip: { callbacks: { label: (context) => context.label + ': ' + (context.parsed / {$divisor}).toLocaleString({$locale}, { {$fraction} }) } } } }");
        }

        $axis = $horizontal ? 'x' : 'y';
        $index = $horizontal ? "indexAxis: 'y'," : '';

        return RawJs::make(<<<JS
        {
            {$index}
            plugins: { {$legendOption} tooltip: { callbacks: { label: (context) => context.dataset.label + ': ' + (context.parsed.{$axis} / {$divisor}).toLocaleString({$locale}, { {$fraction} }) } } },
            scales: { {$axis}: { beginAtZero: true, min: 0, ticks: { callback: (value) => (value / {$divisor}).toLocaleString({$locale}) } } },
        }
        JS);
    }

    /**
     * @param  'line'|'bar'|'doughnut'  $type
     * @return array<string, mixed>
     */
    private function countOptions(string $type, bool $horizontal, bool $showLegend): array
    {
        if ($type === 'doughnut') {
            return ['plugins' => ['legend' => ['position' => 'bottom']]];
        }

        $valueAxis = $horizontal ? 'x' : 'y';
        $options = ['plugins' => ['legend' => $showLegend ? ['position' => 'bottom'] : ['display' => false]], 'scales' => [$valueAxis => ['beginAtZero' => true, 'min' => 0, 'ticks' => ['precision' => 0]]]];

        return $horizontal ? ['indexAxis' => 'y'] + $options : $options;
    }
}
