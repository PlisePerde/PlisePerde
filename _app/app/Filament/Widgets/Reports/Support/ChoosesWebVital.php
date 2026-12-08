<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Reports\Support;

/**
 * The metric (LCP, INP or CLS) a web vitals chart draws, picked in the widget's own filter. The value arrives from the browser,
 * so it is only ever one of the configured report metrics and never reaches a query as typed.
 */
trait ChoosesWebVital
{
    /**
     * @return array<string, string>
     */
    protected function getFilters(): ?array
    {
        $filters = [];

        foreach (config()->array('analytics.rum.report_metrics') as $metric) {
            $filters[(string) $metric] = (string) __('admin_reports.web_vitals.metrics.'.$metric);
        }

        return $filters;
    }

    protected function metric(): string
    {
        $metrics = array_keys($this->getFilters() ?? []);

        return in_array($this->filter, $metrics, true) ? (string) $this->filter : (string) ($metrics[0] ?? 'LCP');
    }

    protected function extraVariant(): string
    {
        return $this->metric();
    }

    /**
     * CLS is kept in thousandths, the times in milliseconds.
     */
    protected function decimals(): ?int
    {
        return $this->metric() === 'CLS' ? 3 : null;
    }
}
