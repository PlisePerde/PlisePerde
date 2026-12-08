<?php

declare(strict_types=1);

namespace App\Services\Reports;

use Carbon\CarbonImmutable;
use Throwable;

/**
 * The date range of a report page. The page state lives in the browser and can be tampered with, so a text that is not a date,
 * an upside-down range or a range older than the longest one the reports allow never reaches a query: the first two give no report,
 * the third has its start moved up (`exports.sales_report_max_days`).
 */
final class ReportPeriod
{
    /**
     * @param  array<string, mixed>  $state  the `from` and `to` entries of the report form
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}|null
     */
    public static function of(array $state): ?array
    {
        if (! is_string($state['from'] ?? null) || ! is_string($state['to'] ?? null)) {
            return null;
        }

        $fromDay = self::dayOf($state['from']);
        $toDay = self::dayOf($state['to']);

        if ($fromDay === null || $toDay === null) {
            return null;
        }

        try {
            $from = CarbonImmutable::createFromFormat('!Y-m-d', $fromDay);
            $to = CarbonImmutable::createFromFormat('!Y-m-d', $toDay);
        } catch (Throwable) {
            return null;
        }

        // A date that PHP had to roll over (31 February) is not the date that was typed.
        if (! $from instanceof CarbonImmutable || ! $to instanceof CarbonImmutable || $from->toDateString() !== $fromDay || $to->toDateString() !== $toDay || $to->lt($from)) {
            return null;
        }

        return [$from->max($to->subDays(config()->integer('exports.sales_report_max_days'))), $to];
    }

    /**
     * The start the reports really use when the picked start is older than the longest range they allow; null when nothing was moved.
     *
     * @param  array<string, mixed>  $state  the `from` and `to` entries of the report form
     */
    public static function clippedStart(array $state): ?CarbonImmutable
    {
        $period = self::of($state);
        $picked = is_string($state['from'] ?? null) ? self::dayOf($state['from']) : null;

        return $period !== null && $picked !== null && $period[0]->toDateString() !== $picked ? $period[0] : null;
    }

    /**
     * The `Y-m-d` day of a picked date. The date picker keeps its state as a day or as the start of that day (`Y-m-d 00:00:00`),
     * whichever way the value arrived; any other text is not a day.
     */
    private static function dayOf(string $value): ?string
    {
        return preg_match('/^(\d{4}-\d{2}-\d{2})(?: 00:00:00)?$/', $value, $parts) === 1 ? $parts[1] : null;
    }
}
