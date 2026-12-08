<?php

declare(strict_types=1);

namespace App\Services\Reports;

use Illuminate\Support\Facades\Storage;

/**
 * The newest stored monthly measurement report (ADR-0061), read from the JSON file `reports:monthly` wrote. It builds nothing:
 * only the month and how many of its targets were missed.
 */
final class LatestMonthlyReport
{
    /**
     * @return array<string, mixed>|null the stored report as `MonthlyMeasurementReport::build()` wrote it; null when none is stored or the newest cannot be read
     */
    public function report(): ?array
    {
        $disk = Storage::disk('local');
        $files = $disk->files(config()->string('success_metrics.report_directory'));
        rsort($files);
        $report = $files === [] ? null : json_decode((string) $disk->get($files[0]), true);

        return is_array($report) && is_string($report['month'] ?? null) ? $report : null;
    }

    /**
     * @return array{month: string, missed: int}|null null when no report is stored or the newest one cannot be read
     */
    public function summary(): ?array
    {
        $report = $this->report();

        if ($report === null) {
            return null;
        }

        $verdicts = [
            ...array_map(static fn (mixed $metric): mixed => is_array($metric) ? ($metric['within_target'] ?? null) : null, array_values((array) ($report['web_vitals'] ?? []))),
            $report['conversion']['not_below_previous'] ?? null,
            $report['backups']['healthy'] ?? null,
        ];

        return ['month' => (string) $report['month'], 'missed' => count(array_filter($verdicts, static fn (mixed $verdict): bool => $verdict === false))];
    }
}
